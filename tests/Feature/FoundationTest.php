<?php

namespace Tests\Feature;

use App\Jobs\HealthCheckTestJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_health_endpoint_returns_ok_without_sensitive_configuration(): void
    {
        $response = $this->get('/health');

        $response->assertOk()
            ->assertJsonStructure(['status', 'timestamp'])
            ->assertJsonPath('status', 'ok');

        $content = (string) $response->getContent();
        $this->assertStringNotContainsString('APP_KEY', $content);
        $this->assertStringNotContainsString('OPENAI_', $content);
        $this->assertStringNotContainsString('DB_', $content);
    }

    public function test_application_timezone_is_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
    }

    public function test_private_knowledge_disk_is_isolated_from_public_web_root(): void
    {
        Storage::fake('knowledge');
        Storage::disk('knowledge')->put('test-doc.txt', 'approved content');

        Storage::disk('knowledge')->assertExists('test-doc.txt');

        $diskConfig = config('filesystems.disks.knowledge');
        $this->assertFalse($diskConfig['serve']);
        $this->assertSame('private', $diskConfig['visibility']);
        $this->assertStringContainsString('private', (string) $diskConfig['root']);
        $this->assertFileDoesNotExist(public_path('storage/test-doc.txt'));
    }

    public function test_queue_can_process_test_job(): void
    {
        $marker = 'phase01-check';

        HealthCheckTestJob::dispatch($marker);

        $this->assertSame('processed', Cache::get("health_job:{$marker}"));
    }
}
