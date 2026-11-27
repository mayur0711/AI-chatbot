<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AdminNote extends Model
{
    protected $fillable = [
        'admin_id',
        'noteable_type',
        'noteable_id',
        'body',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function noteable(): MorphTo
    {
        return $this->morphTo();
    }
}
