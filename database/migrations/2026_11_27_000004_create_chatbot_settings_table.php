<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->unique()->constrained('chatbots')->cascadeOnDelete();
            $table->text('welcome_message');
            $table->string('subtitle', 160)->nullable();
            $table->string('primary_color', 20)->default('#16232A');
            $table->string('secondary_color', 20)->default('#FF5B04');
            $table->string('position', 20)->default('bottom-right');
            $table->json('suggested_prompts')->nullable();
            $table->json('allowed_domains')->nullable();
            $table->string('official_contact_url', 255)->nullable();
            $table->string('official_contact_email', 255)->nullable();
            $table->unsignedSmallInteger('max_context_messages')->default(12);
            $table->unsignedSmallInteger('max_output_tokens')->default(800);
            $table->string('ai_model', 80)->default('gpt-4o-mini');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_settings');
    }
};
