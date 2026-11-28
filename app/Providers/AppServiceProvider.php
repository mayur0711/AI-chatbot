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
use App\Services\Ai\LocalApprovedKnowledgeProvider;
use App\Services\Ai\OpenAiResponsesProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiProviderInterface::class, function () {
            return config('services.openai.driver') === 'local_approved'
                ? new LocalApprovedKnowledgeProvider
                : new OpenAiResponsesProvider;
        });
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

        RateLimiter::for('chat-public', function (Request $request): Limit {
            $token = (string) ($request->header('X-Visitor-Token') ?: $request->ip());

            return Limit::perMinute((int) env('CHAT_RATE_LIMIT_PER_MINUTE', 30))
                ->by(sha1($token.'|'.$request->ip()));
        });

        RateLimiter::for('chat-start', function (Request $request): Limit {
            return Limit::perMinute((int) config('security.chat_start_rate_limit_per_minute', 10))
                ->by((string) $request->ip());
        });
    }
}
