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
            'suggested_prompts' => ['nullable', 'array', 'max:6'],
            'suggested_prompts.*' => ['string', 'max:160'],
            'allowed_domains' => ['nullable', 'array', 'max:20'],
            'allowed_domains.*' => ['string', 'max:190'],
            'official_contact_url' => ['nullable', 'url:http,https', 'max:255'],
            'official_contact_email' => ['nullable', 'email', 'max:255'],
            'max_context_messages' => ['required', 'integer', 'min:2', 'max:30'],
            'max_output_tokens' => ['required', 'integer', 'min:100', 'max:2000'],
        ];
    }
}
