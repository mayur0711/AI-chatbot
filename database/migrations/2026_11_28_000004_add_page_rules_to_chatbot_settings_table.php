<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_settings', function (Blueprint $table): void {
            $table->json('page_rules')->nullable()->after('suggested_prompts');
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_settings', function (Blueprint $table): void {
            $table->dropColumn('page_rules');
        });
    }
};
