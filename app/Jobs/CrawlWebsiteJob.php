<?php

namespace App\Jobs;

use App\Models\Admin;
use App\Models\CrawlRun;
use App\Models\Website;
use App\Services\Crawler\SecureCrawlerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CrawlWebsiteJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $websiteId,
        public readonly string $mode,
        public readonly string $targetUrl,
        public readonly ?int $actorId = null,
        public readonly ?int $crawlRunId = null,
    ) {}

    public function handle(SecureCrawlerService $crawler): void
    {
        $website = Website::find($this->websiteId);
        if (! $website) {
            return;
        }

        $actor = $this->actorId ? Admin::find($this->actorId) : null;
        $run = $this->crawlRunId ? CrawlRun::find($this->crawlRunId) : null;

        $crawler->run($website, $this->mode, $this->targetUrl, $actor, $run);
    }
}
