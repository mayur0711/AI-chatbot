<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeStoreAssignment extends Model
{
    protected $fillable = [
        'chatbot_id',
        'knowledge_source_id',
        'provider',
        'vector_store_id',
        'vector_store_file_id',
        'status',
        'last_synced_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'last_synced_at' => 'datetime',
        ];
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function knowledgeSource(): BelongsTo
    {
        return $this->belongsTo(KnowledgeSource::class);
    }
}
