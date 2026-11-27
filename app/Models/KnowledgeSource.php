<?php

namespace App\Models;

use Database\Factories\KnowledgeSourceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KnowledgeSource extends Model
{
    /** @use HasFactory<KnowledgeSourceFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'chatbot_id',
        'website_id',
        'type',
        'title',
        'category',
        'source_url',
        'status',
        'checksum',
        'security_flags',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'last_indexed_at',
    ];

    protected function casts(): array
    {
        return [
            'security_flags' => 'array',
            'reviewed_at' => 'datetime',
            'last_indexed_at' => 'datetime',
        ];
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(KnowledgeFile::class);
    }

    public function storeAssignments(): HasMany
    {
        return $this->hasMany(KnowledgeStoreAssignment::class);
    }
}
