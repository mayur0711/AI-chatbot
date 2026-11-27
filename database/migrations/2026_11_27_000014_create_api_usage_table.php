<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->string('provider', 40)->default('openai');
            $table->string('model', 80);
            $table->string('operation', 40)->index();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('file_search_calls')->default(0);
            $table->decimal('estimated_cost_usd', 10, 6)->default(0);
            $table->string('status', 24)->default('success')->index();
            $table->string('error_code', 64)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['chatbot_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_usage');
    }
};
