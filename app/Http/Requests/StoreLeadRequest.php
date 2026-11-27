<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'business_name' => ['nullable', 'string', 'max:160'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'interested_service' => ['required', 'string', 'max:120'],
            'requirements' => ['required', 'string', 'max:3000'],
            'budget_range' => ['nullable', 'string', 'max:80'],
            'expected_timeline' => ['nullable', 'string', 'max:80'],
            'consent_accepted' => ['required', 'accepted'],
        ];
    }
}
