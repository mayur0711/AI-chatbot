<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotSetting extends Model
{
    protected $fillable = [
        'chatbot_id',
        'welcome_message',
        'subtitle',
        'primary_color',
        'secondary_color',
        'position',
        'suggested_prompts',
        'allowed_domains',
        'official_contact_url',
        'official_contact_email',
        'max_context_messages',
        'max_output_tokens',
        'ai_model',
    ];

    protected function casts(): array
    {
        return [
            'suggested_prompts' => 'array',
            'allowed_domains' => 'array',
            'max_context_messages' => 'integer',
            'max_output_tokens' => 'integer',
        ];
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }
}
