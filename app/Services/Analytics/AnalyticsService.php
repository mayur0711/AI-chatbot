<?php

namespace App\Services\Analytics;

use App\Models\ApiUsage;
use App\Models\ChatFeedback;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\WidgetEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function summarize(
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $statusFilter = null,
        ?string $serviceFilter = null,
    ): array {
        $from = $fromDate ? CarbonImmutable::parse($fromDate, 'UTC')->startOfDay() : null;
        $to = $toDate ? CarbonImmutable::parse($toDate, 'UTC')->endOfDay() : null;

        $convQuery = Conversation::query()
            ->when($from, fn ($q) => $q->where('started_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('started_at', '<=', $to))
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter));

        $totalConversations = (clone $convQuery)->count();
        $openConversations = (clone $convQuery)->where('status', 'open')->count();
        $resolvedConversations = (clone $convQuery)->where('status', 'resolved')->count();
        $archivedConversations = (clone $convQuery)->where('status', 'archived')->count();

        $conversationsByDay = (clone $convQuery)
            ->select(DB::raw('DATE(started_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw('DATE(started_at)'))
            ->orderByDesc('day')
            ->limit(14)
            ->get()
            ->map(fn ($row): array => ['day' => (string) $row->day, 'total' => (int) $row->total])
            ->all();

        $leadQuery = Lead::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->when($serviceFilter, fn ($q) => $q->where('interested_service', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $serviceFilter).'%'));

        $totalLeads = (clone $leadQuery)->count();
        $conversionRate = $totalConversations > 0
            ? round(($totalLeads / $totalConversations) * 100, 2)
            : 0.0;

        $serviceDistribution = (clone $leadQuery)
            ->select('interested_service', DB::raw('COUNT(*) as total'))
            ->groupBy('interested_service')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => ['service' => (string) $row->interested_service, 'total' => (int) $row->total])
            ->all();

        $msgQuery = Message::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));

        $avgResponseMs = (int) round((float) ((clone $msgQuery)
            ->where('role', 'assistant')
            ->where('status', 'completed')
            ->whereNotNull('response_time_ms')
            ->avg('response_time_ms') ?? 0));

        $commonQuestions = (clone $msgQuery)
            ->where('role', 'visitor')
            ->select('content', DB::raw('COUNT(*) as total'))
            ->groupBy('content')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($row): array => ['question' => (string) $row->content, 'total' => (int) $row->total])
            ->all();

        $unansweredQuestions = Message::query()
            ->where('role', 'assistant')
            ->where('status', 'failed')
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->latest('created_at')
            ->limit(10)
            ->get(['id', 'conversation_id', 'created_at'])
            ->map(function (Message $failedReply): array {
                $question = Message::query()
                    ->where('conversation_id', $failedReply->conversation_id)
                    ->where('role', 'visitor')
                    ->where('id', '<', $failedReply->id)
                    ->latest('id')
                    ->value('content');

                return [
                    'question' => $question ?: '(No preceding visitor message)',
                    'created_at' => $failedReply->created_at?->format('Y-m-d H:i') ?? '',
                ];
            })
            ->all();

        $feedbackCounts = ChatFeedback::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->select('rating', DB::raw('COUNT(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating')
            ->all();

        $usageQuery = ApiUsage::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));

        $usageAgg = (clone $usageQuery)
            ->selectRaw('COALESCE(SUM(input_tokens), 0) as input_tokens, COALESCE(SUM(output_tokens), 0) as output_tokens, COALESCE(SUM(file_search_calls), 0) as file_search_calls, COALESCE(SUM(estimated_cost_usd), 0) as estimated_cost_usd')
            ->first();

        $failedAiRequests = (clone $usageQuery)->where('status', 'failed')->count();

        $eventQuery = WidgetEvent::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));

        $eventCounts = (clone $eventQuery)
            ->select('event_type', DB::raw('COUNT(*) as total'))
            ->groupBy('event_type')
            ->pluck('total', 'event_type')
            ->all();

        $funnel = [
            'widget_opened' => (int) ($eventCounts['widget_opened'] ?? 0),
            'teaser_clicked' => (int) ($eventCounts['teaser_clicked'] ?? 0),
            'prompt_clicked' => (int) ($eventCounts['prompt_clicked'] ?? 0),
            'first_message' => (int) ($eventCounts['first_message'] ?? 0),
            'lead_form_opened' => (int) ($eventCounts['lead_form_opened'] ?? 0),
            'lead_submitted' => (int) ($eventCounts['lead_submitted'] ?? 0),
        ];

        $topFunnelPages = (clone $eventQuery)
            ->whereNotNull('page_path')
            ->where('page_path', '!=', '')
            ->select(
                'page_path',
                DB::raw("SUM(CASE WHEN event_type = 'widget_opened' THEN 1 ELSE 0 END) as opened"),
                DB::raw("SUM(CASE WHEN event_type = 'first_message' THEN 1 ELSE 0 END) as messaged"),
                DB::raw("SUM(CASE WHEN event_type = 'lead_submitted' THEN 1 ELSE 0 END) as leads")
            )
            ->groupBy('page_path')
            ->orderByDesc('opened')
            ->limit(6)
            ->get()
            ->map(fn ($row): array => [
                'page_path' => (string) $row->page_path,
                'opened' => (int) $row->opened,
                'messaged' => (int) $row->messaged,
                'leads' => (int) $row->leads,
            ])
            ->all();

        return [
            'total_conversations' => $totalConversations,
            'open_conversations' => $openConversations,
            'resolved_conversations' => $resolvedConversations,
            'archived_conversations' => $archivedConversations,
            'conversations_by_day' => $conversationsByDay,
            'total_leads' => $totalLeads,
            'lead_conversion_rate' => $conversionRate,
            'service_distribution' => $serviceDistribution,
            'common_questions' => $commonQuestions,
            'unanswered_questions' => $unansweredQuestions,
            'failed_ai_requests' => $failedAiRequests,
            'avg_response_time_ms' => $avgResponseMs,
            'feedback_positive' => (int) ($feedbackCounts['positive'] ?? 0),
            'feedback_negative' => (int) ($feedbackCounts['negative'] ?? 0),
            'input_tokens' => (int) ($usageAgg?->input_tokens ?? 0),
            'output_tokens' => (int) ($usageAgg?->output_tokens ?? 0),
            'file_search_calls' => (int) ($usageAgg?->file_search_calls ?? 0),
            'estimated_cost_usd' => round((float) ($usageAgg?->estimated_cost_usd ?? 0), 6),
            'funnel' => $funnel,
            'top_funnel_pages' => $topFunnelPages,
        ];
    }
}
