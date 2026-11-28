<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\KnowledgeSource;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-security');

        $recentSecurityEvents = AdminActivityLog::query()
            ->whereIn('action', ['admin.login_failed', 'admin.login_throttled', 'knowledge_source.rejected'])
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('admin.security.index', [
            'allowedOrigins' => config('cors.allowed_origins', []),
            'rateLimitPerMinute' => (int) env('CHAT_RATE_LIMIT_PER_MINUTE', 30),
            'blockedSourcesCount' => KnowledgeSource::where('status', 'rejected')->count(),
            'recentSecurityEvents' => $recentSecurityEvents,
        ]);
    }
}
