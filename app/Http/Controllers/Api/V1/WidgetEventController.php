<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\WidgetEvent;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WidgetEventController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'chatbot_id' => ['required', 'string', 'max:64'],
            'event_type' => ['required', 'string', Rule::in(WidgetEvent::ALLOWED_TYPES)],
            'page_path' => ['nullable', 'string', 'max:255'],
            'session_key' => ['nullable', 'string', 'max:80'],
        ]);

        $chatbot = Chatbot::query()
            ->where('public_id', $validated['chatbot_id'])
            ->where('is_active', true)
            ->first();

        if (! $chatbot) {
            return ApiResponse::error('chatbot_not_found', 'Chatbot not found or inactive.', 404);
        }

        $pagePath = $validated['page_path'] ?? null;
        if (is_string($pagePath) && $pagePath !== '') {
            $parsed = parse_url($pagePath, PHP_URL_PATH);
            $pagePath = is_string($parsed) && $parsed !== '' ? $parsed : $pagePath;
        }

        WidgetEvent::create([
            'chatbot_id' => $chatbot->id,
            'event_type' => $validated['event_type'],
            'page_path' => $pagePath,
            'session_key' => $validated['session_key'] ?? null,
            'created_at' => now('UTC'),
        ]);

        return ApiResponse::success(['recorded' => true], 201);
    }
}
