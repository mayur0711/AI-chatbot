<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->foreignId('website_id')->nullable()->constrained('websites')->nullOnDelete();
            $table->string('type', 24)->index();
            $table->string('title', 200);
            $table->string('category', 80)->nullable()->index();
            $table->string('source_url', 512)->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->string('checksum', 64)->nullable()->index();
            $table->json('security_flags')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('last_indexed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['chatbot_id', 'status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_sources');
    }
};
