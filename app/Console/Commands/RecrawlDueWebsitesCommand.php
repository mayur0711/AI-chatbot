<?php

namespace App\Console\Commands;

use App\Jobs\CrawlWebsiteJob;
use App\Models\Website;
use Illuminate\Console\Command;

class RecrawlDueWebsitesCommand extends Command
{
    protected $signature = 'crawler:recrawl-due';

    protected $description = 'Queue scheduled recrawls for active websites due for refresh';

    public function handle(): int
    {
        $websites = Website::query()
            ->where('is_active', true)
            ->whereIn('crawl_frequency', ['daily', 'weekly'])
            ->get();

        $queued = 0;
        foreach ($websites as $website) {
            $threshold = $website->crawl_frequency === 'daily'
                ? now('UTC')->subDay()
                : now('UTC')->subWeek();

            if ($website->last_crawled_at && $website->last_crawled_at->gt($threshold)) {
                continue;
            }

            CrawlWebsiteJob::dispatch(
                $website->id,
                'sitemap',
                rtrim($website->base_url, '/').'/sitemap.xml'
            );
            $queued++;
        }

        $this->info("Queued {$queued} scheduled recrawl(s).");

        return self::SUCCESS;
    }
}
