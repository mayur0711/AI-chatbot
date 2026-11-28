<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WidgetEvent extends Model
{
    public $timestamps = false;

    public const ALLOWED_TYPES = [
        'widget_opened',
        'teaser_clicked',
        'prompt_clicked',
        'first_message',
        'lead_form_opened',
        'lead_submitted',
    ];

    protected $fillable = [
        'chatbot_id',
        'event_type',
        'page_path',
        'session_key',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }
}
