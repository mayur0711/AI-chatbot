<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_settings', function (Blueprint $table): void {
            $table->boolean('proactive_enabled')->default(false)->after('position');
            $table->string('proactive_message', 240)->nullable()->after('proactive_enabled');
            $table->unsignedSmallInteger('proactive_delay_seconds')->default(8)->after('proactive_message');
            $table->unsignedTinyInteger('proactive_scroll_percent')->default(0)->after('proactive_delay_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'proactive_enabled',
                'proactive_message',
                'proactive_delay_seconds',
                'proactive_scroll_percent',
            ]);
        });
    }
};
