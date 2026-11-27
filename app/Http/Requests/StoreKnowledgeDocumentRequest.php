<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKnowledgeDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->is_active ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'in:services,support,policies,process,case_studies,testimonials,pricing,faq,contact'],
            'document' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,docx,txt,md,markdown,html,htm',
            ],
        ];
    }
}
