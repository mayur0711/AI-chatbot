<?php

namespace App\Providers;

use App\Contracts\Ai\AiProviderInterface;
use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\KnowledgeSource;
use App\Models\Lead;
use App\Policies\AdminPolicy;
use App\Policies\ChatbotPolicy;
use App\Policies\ConversationPolicy;
use App\Policies\KnowledgeSourcePolicy;
use App\Policies\LeadPolicy;
use App\Services\Ai\OpenAiResponsesProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiProviderInterface::class, OpenAiResponsesProvider::class);
    }

    public function boot(): void
    {
        Gate::policy(Admin::class, AdminPolicy::class);
        Gate::policy(Chatbot::class, ChatbotPolicy::class);
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(KnowledgeSource::class, KnowledgeSourcePolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);

        Gate::define('manage-admins', fn (Admin $admin): bool => $admin->isSuperAdmin());
        Gate::define('manage-security', fn (Admin $admin): bool => $admin->isSuperAdmin());
        Gate::define('manage-integrations', fn (Admin $admin): bool => $admin->isSuperAdmin());
        Gate::define('view-activity-logs', fn (Admin $admin): bool => $admin->isSuperAdmin());
    }
}
