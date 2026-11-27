<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_store_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->foreignId('knowledge_source_id')->nullable()->constrained('knowledge_sources')->nullOnDelete();
            $table->string('provider', 40)->default('openai');
            $table->string('vector_store_id', 120)->index();
            $table->string('vector_store_file_id', 120)->nullable()->index();
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['chatbot_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_store_assignments');
    }
};
