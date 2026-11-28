<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widget_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chatbot_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->string('page_path', 255)->nullable();
            $table->string('session_key', 80)->nullable();
            $table->timestamp('created_at');

            $table->index(['chatbot_id', 'event_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widget_events');
    }
};
