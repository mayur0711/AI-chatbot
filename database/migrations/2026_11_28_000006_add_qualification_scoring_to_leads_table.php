<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->unsignedTinyInteger('qualification_score')->default(0)->after('status');
            $table->string('qualification_tier', 20)->default('general')->after('qualification_score');
            $table->json('qualification_reasons')->nullable()->after('qualification_tier');

            $table->index('qualification_tier');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['qualification_tier']);
            $table->dropColumn([
                'qualification_score',
                'qualification_tier',
                'qualification_reasons',
            ]);
        });
    }
};
