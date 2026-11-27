<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\KnowledgeSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class KnowledgeSourceService
{
    public function __construct(
        private readonly AdminActivityLogger $logger,
    ) {}

    public function approve(KnowledgeSource $source, Admin $admin): KnowledgeSource
    {
        $riskLevel = $source->security_flags['risk_level'] ?? 'clean';
        if ($riskLevel === 'blocked') {
            throw new RuntimeException('This source contains prohibited secrets/credentials and cannot be approved.');
        }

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

            $source->storeAssignments()->update([
                'status' => 'removed',
                'last_synced_at' => now('UTC'),
            ]);

            $this->logger->log($admin, 'knowledge_source.rejected', KnowledgeSource::class, $source->id, [
                'title' => $source->title,
            ]);

            return $source;
        });
    }

    public function deactivate(KnowledgeSource $source, Admin $admin): KnowledgeSource
    {
        return DB::transaction(function () use ($source, $admin): KnowledgeSource {
            $source->forceFill([
                'status' => 'deactivated',
            ])->save();

            $source->storeAssignments()->update([
                'status' => 'removed',
                'last_synced_at' => now('UTC'),
            ]);

            $this->logger->log($admin, 'knowledge_source.deactivated', KnowledgeSource::class, $source->id, [
                'title' => $source->title,
            ]);

            return $source;
        });
    }

    public function delete(KnowledgeSource $source, Admin $admin): void
    {
        DB::transaction(function () use ($source, $admin): void {
            $source->storeAssignments()->update([
                'status' => 'removed',
                'last_synced_at' => now('UTC'),
            ]);

            foreach ($source->files as $file) {
                $disk = Storage::disk($file->disk);
                $disk->delete($file->original_path);
                if ($file->extracted_text_path) {
                    $disk->delete($file->extracted_text_path);
                }
            }

            $title = $source->title;
            $id = $source->id;
            $source->delete();

            $this->logger->log($admin, 'knowledge_source.deleted', KnowledgeSource::class, $id, [
                'title' => $title,
            ]);
        });
    }
}
