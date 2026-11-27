<?php

namespace App\Models;

use Database\Factories\ChatbotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Chatbot extends Model
{
    /** @use HasFactory<ChatbotFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'name',
        'slug',
        'description',
        'is_active',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Chatbot $chatbot): void {
            if (empty($chatbot->public_id)) {
                $chatbot->public_id = 'cb_'.Str::lower(Str::ulid()->toBase32());
            }
        });
    }

    public function setting(): HasOne
    {
        return $this->hasOne(ChatbotSetting::class);
    }

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }

    public function visitors(): HasMany
    {
        return $this->hasMany(Visitor::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function knowledgeSources(): HasMany
    {
        return $this->hasMany(KnowledgeSource::class);
    }

    public function storeAssignments(): HasMany
    {
        return $this->hasMany(KnowledgeStoreAssignment::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function apiUsages(): HasMany
    {
        return $this->hasMany(ApiUsage::class);
    }

    public function promptVersions(): HasMany
    {
        return $this->hasMany(KnowledgePromptVersion::class);
    }
}
