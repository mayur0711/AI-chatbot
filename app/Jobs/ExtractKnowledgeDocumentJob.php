<?php

namespace App\Jobs;

use App\Models\KnowledgeSource;
use App\Services\Knowledge\KnowledgeIngestionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExtractKnowledgeDocumentJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $knowledgeSourceId) {}

    public function handle(KnowledgeIngestionService $ingestionService): void
    {
        $source = KnowledgeSource::find($this->knowledgeSourceId);

        if (! $source) {
            return;
        }

        $ingestionService->processExtraction($source);
    }
}
