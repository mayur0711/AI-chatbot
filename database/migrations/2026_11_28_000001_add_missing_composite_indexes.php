<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_activity_logs', function (Blueprint $table) {
            $table->index(['admin_id', 'action', 'created_at'], 'idx_admin_action_date');
        });
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'role', 'created_at'], 'idx_conv_role_date');
        });
        Schema::table('visitors', function (Blueprint $table) {
            $table->index(['expires_at', 'last_seen_at'], 'idx_expires_cleanup');
        });
        Schema::table('admins', function (Blueprint $table) {
            $table->index(['role', 'is_active'], 'idx_role_active');
        });
        Schema::table('api_usage', function (Blueprint $table) {
            $table->index(['chatbot_id', 'created_at', 'operation'], 'idx_usage_reporting');
        });
        Schema::table('conversations', function (Blueprint $table) {
            $table->index(['chatbot_id', 'status', 'last_message_at'], 'idx_conv_status_recent');
        });
        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->index(['chatbot_id', 'status', 'type'], 'idx_ks_status_type');
        });
        Schema::table('crawl_runs', function (Blueprint $table) {
            $table->index(['website_id', 'status', 'created_at'], 'idx_crawl_recent');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['chatbot_id', 'status', 'created_at'], 'idx_leads_status_date');
        });
        Schema::table('chat_feedback', function (Blueprint $table) {
            $table->index(['conversation_id', 'rating', 'created_at'], 'idx_feedback_conv_rating');
        });
    }

    public function down(): void
    {
        Schema::table('admin_activity_logs', function (Blueprint $table) { $table->dropIndex('idx_admin_action_date'); });
        Schema::table('messages', function (Blueprint $table) { $table->dropIndex('idx_conv_role_date'); });
        Schema::table('visitors', function (Blueprint $table) { $table->dropIndex('idx_expires_cleanup'); });
        Schema::table('admins', function (Blueprint $table) { $table->dropIndex('idx_role_active'); });
        Schema::table('api_usage', function (Blueprint $table) { $table->dropIndex('idx_usage_reporting'); });
        Schema::table('conversations', function (Blueprint $table) { $table->dropIndex('idx_conv_status_recent'); });
        Schema::table('knowledge_sources', function (Blueprint $table) { $table->dropIndex('idx_ks_status_type'); });
        Schema::table('crawl_runs', function (Blueprint $table) { $table->dropIndex('idx_crawl_recent'); });
        Schema::table('leads', function (Blueprint $table) { $table->dropIndex('idx_leads_status_date'); });
        Schema::table('chat_feedback', function (Blueprint $table) { $table->dropIndex('idx_feedback_conv_rating'); });
    }
};