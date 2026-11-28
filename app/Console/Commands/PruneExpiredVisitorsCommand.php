<?php

namespace App\Console\Commands;

use App\Models\Visitor;
use Illuminate\Console\Command;

class PruneExpiredVisitorsCommand extends Command
{
    protected $signature = 'visitors:prune-expired';

    protected $description = 'Remove expired visitor sessions and their associated conversations per retention policy';

    public function handle(): int
    {
        $deleted = Visitor::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now('UTC'))
            ->delete();

        $this->info("Pruned {$deleted} expired visitor session(s).");

        return self::SUCCESS;
    }
}
