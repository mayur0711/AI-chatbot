<?php

namespace App\Jobs;

use App\Models\KnowledgeSource;
use App\Services\Ai\VectorStoreSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IndexKnowledgeSourceJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $knowledgeSourceId) {}

    public function handle(VectorStoreSyncService $syncService): void
    {
        $source = KnowledgeSource::find($this->knowledgeSourceId);
        if (! $source || $source->status !== 'approved') {
            return;
        }

        $syncService->syncApprovedSource($source);
    }
}
