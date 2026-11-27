<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('base_url', 255);
            $table->string('allowed_host', 190)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->json('include_patterns')->nullable();
            $table->json('exclude_patterns')->nullable();
            $table->string('crawl_frequency', 32)->default('manual');
            $table->timestamp('last_crawled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['chatbot_id', 'allowed_host']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
