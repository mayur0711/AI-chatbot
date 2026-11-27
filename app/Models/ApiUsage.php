<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiUsage extends Model
{
    public $timestamps = false;

    protected $table = 'api_usage';

    protected $fillable = [
        'chatbot_id',
        'conversation_id',
        'message_id',
        'provider',
        'model',
        'operation',
        'input_tokens',
        'output_tokens',
        'file_search_calls',
        'estimated_cost_usd',
        'status',
        'error_code',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'file_search_calls' => 'integer',
            'estimated_cost_usd' => 'decimal:6',
            'created_at' => 'datetime',
        ];
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
