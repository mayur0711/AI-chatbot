<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\KnowledgeSource;
use Illuminate\Support\Facades\DB;

class KnowledgeSourceService
{
    public function __construct(
        private readonly AdminActivityLogger $logger,
    ) {}

    public function approve(KnowledgeSource $source, Admin $admin): KnowledgeSource
    {
        return DB::transaction(function () use ($source, $admin): KnowledgeSource {
            $source->forceFill([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now('UTC'),
                'rejection_reason' => null,
            ])->save();

            $this->logger->log($admin, 'knowledge_source.approved', KnowledgeSource::class, $source->id, [
                'title' => $source->title,
            ]);

            return $source;
        });
    }

    public function reject(KnowledgeSource $source, Admin $admin, string $reason): KnowledgeSource
    {
        return DB::transaction(function () use ($source, $admin, $reason): KnowledgeSource {
            $source->forceFill([
                'status' => 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now('UTC'),
                'rejection_reason' => $reason,
            ])->save();

            $this->logger->log($admin, 'knowledge_source.rejected', KnowledgeSource::class, $source->id, [
                'title' => $source->title,
            ]);

            return $source;
        });
    }
}
