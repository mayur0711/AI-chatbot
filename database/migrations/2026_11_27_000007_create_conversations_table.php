<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained('visitors')->cascadeOnDelete();
            $table->foreignId('website_id')->nullable()->constrained('websites')->nullOnDelete();
            $table->string('public_id', 36)->unique();
            $table->string('status', 24)->default('open')->index();
            $table->string('page_url', 512)->nullable();
            $table->timestamp('started_at')->useCurrent()->index();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['chatbot_id', 'status', 'last_message_at']);
            $table->index(['visitor_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
