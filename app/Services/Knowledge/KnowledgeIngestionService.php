<?php

namespace App\Services\Knowledge;

use App\Jobs\ExtractKnowledgeDocumentJob;
use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\KnowledgeFile;
use App\Models\KnowledgeSource;
use App\Services\AdminActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class KnowledgeIngestionService
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'docx', 'txt', 'md', 'markdown', 'html', 'htm'];

    public function __construct(
        private readonly TextExtractor $extractor,
        private readonly SecurityScreener $screener,
        private readonly AdminActivityLogger $logger,
    ) {}

    public function ingestUpload(
        Chatbot $chatbot,
        UploadedFile $file,
        string $title,
        string $category,
        Admin $actor,
    ): KnowledgeSource {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException('Unsupported file format.');
        }

        $contents = $file->get();
        if ($contents === false || $contents === '') {
            throw new RuntimeException('Uploaded file is empty.');
        }

        $checksum = hash('sha256', $contents);

        $duplicate = KnowledgeSource::query()
            ->where('chatbot_id', $chatbot->id)
            ->where('checksum', $checksum)
            ->first();

        if ($duplicate) {
            throw new RuntimeException("Duplicate document detected (matches \"{$duplicate->title}\").");
        }

        $disk = Storage::disk('knowledge');
        $storedPath = "originals/{$chatbot->id}/".Str::uuid().".{$extension}";
        $disk->put($storedPath, $contents);

        $source = DB::transaction(function () use ($chatbot, $file, $title, $category, $checksum, $storedPath, $actor): KnowledgeSource {
            $source = KnowledgeSource::create([
                'chatbot_id' => $chatbot->id,
                'type' => 'document',
                'title' => $title,
                'category' => $category,
                'status' => 'draft',
                'checksum' => $checksum,
            ]);

            KnowledgeFile::create([
                'knowledge_source_id' => $source->id,
                'disk' => 'knowledge',
                'original_path' => $storedPath,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'file_size_bytes' => $file->getSize() ?: 0,
                'checksum' => $checksum,
            ]);

            $this->logger->log($actor, 'knowledge_source.uploaded', KnowledgeSource::class, $source->id, [
                'title' => $source->title,
                'category' => $category,
            ]);

            return $source;
        });

        ExtractKnowledgeDocumentJob::dispatch($source->id);

        return $source->fresh(['files']);
    }

    public function processExtraction(KnowledgeSource $source): KnowledgeSource
    {
        $file = $source->files()->latest('id')->first();
        if (! $file) {
            $source->forceFill(['status' => 'failed'])->save();

            return $source;
        }

        $disk = Storage::disk($file->disk);

        try {
            $source->forceFill(['status' => 'extracting'])->save();

            $absolutePath = $disk->path($file->original_path);
            $extension = pathinfo($file->original_filename, PATHINFO_EXTENSION);

            $extractedText = $this->extractor->extract($absolutePath, $extension, $source->title);

            $extractedPath = "extracted/{$source->chatbot_id}/{$source->id}.txt";
            $disk->put($extractedPath, $extractedText);

            $file->forceFill(['extracted_text_path' => $extractedPath])->save();

            $source->forceFill(['status' => 'screening'])->save();
            $screening = $this->screener->screen($extractedText);

            $source->forceFill([
                'status' => 'pending_review',
                'security_flags' => $screening,
            ])->save();
        } catch (Throwable $e) {
            $source->forceFill([
                'status' => 'failed',
                'security_flags' => [
                    'risk_level' => 'error',
                    'flags' => [['rule' => 'extraction_error', 'severity' => 'error', 'excerpt' => $e->getMessage()]],
                ],
            ])->save();
        }

        return $source->fresh(['files']);
    }
}
