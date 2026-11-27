<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrawlRun extends Model
{
    protected $fillable = [
        'website_id',
        'triggered_by',
        'mode',
        'target_url',
        'status',
        'pages_discovered',
        'pages_staged',
        'pages_updated',
        'pages_removed',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'pages_discovered' => 'integer',
            'pages_staged' => 'integer',
            'pages_updated' => 'integer',
            'pages_removed' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'triggered_by');
    }
}
