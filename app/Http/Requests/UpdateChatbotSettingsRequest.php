<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChatbotSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_active ?? false;
    }

    public function rules(): array
    {
        return [
            'welcome_message' => ['required', 'string', 'max:1000'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'position' => ['required', 'in:bottom-right,bottom-left'],
            'proactive_enabled' => ['nullable', 'boolean'],
            'proactive_message' => ['nullable', 'string', 'max:240'],
            'proactive_delay_seconds' => ['nullable', 'integer', 'min:0', 'max:120'],
            'proactive_scroll_percent' => ['nullable', 'integer', 'min:0', 'max:90'],
            'suggested_prompts' => ['nullable', 'array', 'max:6'],
            'suggested_prompts.*' => ['string', 'max:160'],
            'page_rules' => ['nullable', 'array', 'max:15'],
            'page_rules.*.path_pattern' => ['nullable', 'string', 'max:120'],
            'page_rules.*.welcome_message' => ['nullable', 'string', 'max:500'],
            'page_rules.*.proactive_message' => ['nullable', 'string', 'max:240'],
            'page_rules.*.suggested_prompts_text' => ['nullable', 'string', 'max:600'],
            'allowed_domains' => ['nullable', 'array', 'max:20'],
            'allowed_domains.*' => ['string', 'max:190'],
            'official_contact_url' => ['nullable', 'url:http,https', 'max:255'],
            'official_contact_email' => ['nullable', 'email', 'max:255'],
            'max_context_messages' => ['required', 'integer', 'min:2', 'max:30'],
            'max_output_tokens' => ['required', 'integer', 'min:100', 'max:2000'],
        ];
    }
}
