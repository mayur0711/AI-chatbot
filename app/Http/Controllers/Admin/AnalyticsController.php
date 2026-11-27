<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Conversation;
use App\Services\AdminActivityLogger;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics): View
    {
        Gate::authorize('viewAny', Conversation::class);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'in:open,resolved,archived'],
            'service' => ['nullable', 'string', 'max:120'],
        ]);

        $metrics = $analytics->summarize(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            $validated['status'] ?? null,
            $validated['service'] ?? null,
        );

        return view('admin.analytics.index', [
            'metrics' => $metrics,
            'filters' => $validated,
        ]);
    }

    public function exportCsv(Request $request, AnalyticsService $analytics, AdminActivityLogger $logger): StreamedResponse
    {
        Gate::authorize('viewAny', Conversation::class);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'in:open,resolved,archived'],
            'service' => ['nullable', 'string', 'max:120'],
        ]);

        $metrics = $analytics->summarize(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            $validated['status'] ?? null,
            $validated['service'] ?? null,
        );

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $logger->log($actor, 'analytics.exported_csv', null, null, [
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
        ], $request);

        return response()->streamDownload(function () use ($metrics): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['Metric', 'Value', 'Notes']);
            fputcsv($out, ['Total Conversations', $metrics['total_conversations'], '']);
            fputcsv($out, ['Open Conversations', $metrics['open_conversations'], '']);
            fputcsv($out, ['Resolved Conversations', $metrics['resolved_conversations'], '']);
            fputcsv($out, ['Total Leads', $metrics['total_leads'], '']);
            fputcsv($out, ['Lead Conversion Rate (%)', $metrics['lead_conversion_rate'], 'Denominator: Total Conversations']);
            fputcsv($out, ['Average Response Time (ms)', $metrics['avg_response_time_ms'], 'Completed assistant replies']);
            fputcsv($out, ['Failed AI Requests', $metrics['failed_ai_requests'], '']);
            fputcsv($out, ['Feedback Positive (Useful)', $metrics['feedback_positive'], '']);
            fputcsv($out, ['Feedback Negative (Not useful)', $metrics['feedback_negative'], '']);
            fputcsv($out, ['Input Tokens', $metrics['input_tokens'], '']);
            fputcsv($out, ['Output Tokens', $metrics['output_tokens'], '']);
            fputcsv($out, ['File Search Calls', $metrics['file_search_calls'], '']);
            fputcsv($out, ['Estimated API Cost (USD)', $metrics['estimated_cost_usd'], 'Estimate only; distinct from actual OpenAI invoice']);

            fclose($out);
        }, 'visiontech-analytics-'.now('UTC')->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
