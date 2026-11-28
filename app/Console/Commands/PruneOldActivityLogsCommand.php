<?php

namespace App\Console\Commands;

use App\Models\AdminActivityLog;
use Illuminate\Console\Command;

class PruneOldActivityLogsCommand extends Command
{
    protected $signature = 'activity-logs:prune {--days=90 : Delete logs older than this many days}';

    protected $description = 'Remove old admin activity logs beyond retention period';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now('UTC')->subDays($days);

        $deleted = AdminActivityLog::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deleted} admin activity log(s) older than {$days} days.");

        return self::SUCCESS;
    }
}