<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        return ApiResponse::success([
            'chatbot_id' => $chatbot->public_id,
            'name' => $chatbot->name,
            'subtitle' => $setting->subtitle ?? 'Customer Support & Project Enquiries',
            'welcome_message' => $setting->welcome_message,
            'primary_color' => $setting->primary_color,
            'secondary_color' => $setting->secondary_color,
            'position' => $setting->position,
            'suggested_prompts' => $setting->suggested_prompts ?? [],
            'official_contact_url' => $setting->official_contact_url,
            'privacy_notice' => 'Conversations are used to assist your enquiry. Please avoid sharing passwords or payment card details.',
        ]);
    }
}
