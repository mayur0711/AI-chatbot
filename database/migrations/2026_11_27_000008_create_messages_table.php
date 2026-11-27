<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->string('role', 20)->index();
            $table->text('content');
            $table->string('status', 24)->default('completed')->index();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->json('source_labels')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
