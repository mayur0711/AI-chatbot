<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crawl_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained('websites')->cascadeOnDelete();
            $table->foreignId('triggered_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('mode', 24)->default('url');
            $table->string('target_url', 512);
            $table->string('status', 24)->default('queued')->index();
            $table->unsignedInteger('pages_discovered')->default(0);
            $table->unsignedInteger('pages_staged')->default(0);
            $table->unsignedInteger('pages_updated')->default(0);
            $table->unsignedInteger('pages_removed')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['website_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crawl_runs');
    }
};
