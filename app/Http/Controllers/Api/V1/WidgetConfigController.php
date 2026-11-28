<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WidgetConfigController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $chatbotId = (string) $request->query('chatbot_id', '');

        $chatbot = $chatbotId !== ''
            ? Chatbot::query()->where('public_id', $chatbotId)->where('is_active', true)->with('setting')->first()
            : Chatbot::query()->where('is_default', true)->where('is_active', true)->with('setting')->first();

        if (! $chatbot || ! $chatbot->setting) {
            return ApiResponse::error('chatbot_not_found', 'Requested chatbot configuration was not found or is inactive.', 404);
        }

        $setting = $chatbot->setting;
        $pagePath = $this->resolvePagePath($request);
        $matchedRule = $this->matchPageRule($setting->page_rules ?? [], $pagePath);

        $welcomeMessage = ($matchedRule['welcome_message'] ?? null) ?: $setting->welcome_message;
        $proactiveMessage = ($matchedRule['proactive_message'] ?? null)
            ?: ($setting->proactive_message ?: 'Need help with Shopify or digital growth? Ask us!');
        $suggestedPrompts = ! empty($matchedRule['suggested_prompts'])
            ? $matchedRule['suggested_prompts']
            : ($setting->suggested_prompts ?? []);

        return ApiResponse::success([
            'chatbot_id' => $chatbot->public_id,
            'name' => $chatbot->name,
            'subtitle' => $setting->subtitle ?? 'Customer Support & Project Enquiries',
            'welcome_message' => $welcomeMessage,
            'primary_color' => $setting->primary_color,
            'secondary_color' => $setting->secondary_color,
            'position' => $setting->position,
            'proactive_greeting' => [
                'enabled' => (bool) $setting->proactive_enabled,
                'message' => $proactiveMessage,
                'delay_seconds' => (int) ($setting->proactive_delay_seconds ?? 8),
                'scroll_percent' => (int) ($setting->proactive_scroll_percent ?? 0),
            ],
            'suggested_prompts' => $suggestedPrompts,
            'matched_page_rule' => $matchedRule['path_pattern'] ?? null,
            'official_contact_url' => $setting->official_contact_url,
            'privacy_notice' => 'Conversations are used to assist your enquiry. Please avoid sharing passwords or payment card details.',
        ]);
    }

    private function resolvePagePath(Request $request): string
    {
        $raw = (string) ($request->query('page_path') ?: $request->query('page_url', ''));
        if ($raw === '') {
            return '/';
        }

        $path = parse_url($raw, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return str_starts_with($raw, '/') ? $raw : '/'.$raw;
        }

        return $path;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     * @return array<string, mixed>|null
     */
    private function matchPageRule(array $rules, string $pagePath): ?array
    {
        $normalizedPath = '/'.ltrim($pagePath, '/');

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }
            $pattern = trim((string) ($rule['path_pattern'] ?? ''));
            if ($pattern === '') {
                continue;
            }
            $normalizedPattern = '/'.ltrim($pattern, '/');
            if (Str::is($normalizedPattern, $normalizedPath)) {
                return $rule;
            }
        }

        return null;
    }
}
