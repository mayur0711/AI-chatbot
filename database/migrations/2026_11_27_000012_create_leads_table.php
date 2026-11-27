<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 255)->index();
            $table->string('phone', 40)->nullable();
            $table->string('business_name', 160)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->string('interested_service', 120)->index();
            $table->text('requirements');
            $table->string('budget_range', 80)->nullable();
            $table->string('expected_timeline', 80)->nullable();
            $table->boolean('consent_accepted')->default(false);
            $table->text('consent_text');
            $table->string('consent_version', 32);
            $table->timestamp('consented_at')->nullable();
            $table->string('status', 32)->default('new')->index();
            $table->string('source', 40)->default('widget');
            $table->timestamps();

            $table->index(['chatbot_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
