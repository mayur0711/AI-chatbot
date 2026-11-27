<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeFile extends Model
{
    protected $fillable = [
        'knowledge_source_id',
        'disk',
        'original_path',
        'extracted_text_path',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'checksum',
        'openai_file_id',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(KnowledgeSource::class, 'knowledge_source_id');
    }
}
