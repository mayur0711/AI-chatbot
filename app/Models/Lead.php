<?php

namespace App\Models;

use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    protected $fillable = [
        'chatbot_id',
        'conversation_id',
        'name',
        'email',
        'phone',
        'business_name',
        'website_url',
        'interested_service',
        'requirements',
        'budget_range',
        'expected_timeline',
        'consent_accepted',
        'consent_text',
        'consent_version',
        'consented_at',
        'status',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'consent_accepted' => 'boolean',
            'consented_at' => 'datetime',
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

    public function adminNotes(): MorphMany
    {
        return $this->morphMany(AdminNote::class, 'noteable');
    }
}
