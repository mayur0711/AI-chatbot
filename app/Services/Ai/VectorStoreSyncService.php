<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProviderInterface;
use App\Models\KnowledgeSource;
use App\Models\KnowledgeStoreAssignment;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VectorStoreSyncService
{
    public function __construct(
        private readonly AiProviderInterface $provider,
    ) {}

    public function getActiveVectorStoreId(int $chatbotId): ?string
    {
        return KnowledgeStoreAssignment::query()
            ->where('chatbot_id', $chatbotId)
            ->where('provider', 'openai')
            ->where('status', 'active')
            ->value('vector_store_id');
    }

    public function syncApprovedSource(KnowledgeSource $source): KnowledgeStoreAssignment
    {
        if ($source->status !== 'approved') {
            throw new RuntimeException('Only approved knowledge sources may be indexed.');
        }

        if (($source->security_flags['risk_level'] ?? 'clean') === 'blocked') {
            throw new RuntimeException('Blocked knowledge sources cannot be indexed.');
        }

        $file = $source->files()->latest('id')->first();
        if (! $file || ! $file->extracted_text_path) {
            throw new RuntimeException('Extracted text file is missing for this knowledge source.');
        }

        $disk = Storage::disk($file->disk);
        if (! $disk->exists($file->extracted_text_path)) {
            throw new RuntimeException('Extracted text file does not exist on private storage.');
        }

        $vectorStoreId = KnowledgeStoreAssignment::query()
            ->where('chatbot_id', $source->chatbot_id)
            ->where('provider', 'openai')
            ->where('status', '!=', 'removed')
            ->value('vector_store_id');

        if (! $vectorStoreId) {
            $vectorStoreId = $this->provider->createVectorStore("chatbot-{$source->chatbot_id}");
        }

        $source->forceFill(['status' => 'indexing'])->save();

        $absolutePath = $disk->path($file->extracted_text_path);
        $openAiFileId = $this->provider->uploadFile($absolutePath, "source-{$source->id}.txt");
        $file->forceFill(['openai_file_id' => $openAiFileId])->save();

        $attached = $this->provider->attachFileToVectorStore($vectorStoreId, $openAiFileId);

        $status = $attached['status'];
        if ($status !== 'completed') {
            $status = $this->provider->getVectorStoreFileStatus($vectorStoreId, $openAiFileId);
        }

        $assignmentStatus = $status === 'completed' ? 'active' : ($status === 'failed' ? 'failed' : 'indexing');

        $assignment = KnowledgeStoreAssignment::updateOrCreate(
            [
                'chatbot_id' => $source->chatbot_id,
                'knowledge_source_id' => $source->id,
                'provider' => 'openai',
            ],
            [
                'vector_store_id' => $vectorStoreId,
                'vector_store_file_id' => $openAiFileId,
                'status' => $assignmentStatus,
                'last_synced_at' => now('UTC'),
                'error_message' => $assignmentStatus === 'failed' ? 'OpenAI indexing failed.' : null,
            ]
        );

        $source->forceFill([
            'status' => $assignmentStatus === 'active' ? 'active' : ($assignmentStatus === 'failed' ? 'failed' : 'indexing'),
            'last_indexed_at' => $assignmentStatus === 'active' ? now('UTC') : null,
        ])->save();

        return $assignment;
    }

    public function removeSource(KnowledgeSource $source): void
    {
        $assignments = $source->storeAssignments()
            ->where('provider', 'openai')
            ->where('status', '!=', 'removed')
            ->get();

        foreach ($assignments as $assignment) {
            if ($assignment->vector_store_file_id) {
                $this->provider->removeFileFromVectorStore(
                    $assignment->vector_store_id,
                    $assignment->vector_store_file_id
                );
            }

            $assignment->forceFill([
                'status' => 'removed',
                'last_synced_at' => now('UTC'),
            ])->save();
        }
    }
}
