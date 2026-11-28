<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ChatbotSettingsController;
use App\Http\Controllers\Admin\ConversationsController;
use App\Http\Controllers\Admin\CrawlerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\IntegrationsController;
use App\Http\Controllers\Admin\KnowledgeBaseController;
use App\Http\Controllers\Admin\LeadsController;
use App\Http\Controllers\Admin\SecurityController;
use App\Models\Chatbot;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.overview');
});

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now('UTC')->toIso8601String(),
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->name('health');

Route::get('/widget-demo', function () {
    $chatbotId = Chatbot::query()->where('is_default', true)->value('public_id') ?? '';

    return view('widget-demo', ['chatbotId' => $chatbotId]);
})->name('widget.demo');

Route::get('/widget-demo', function () {
    $chatbotId = Chatbot::query()->where('is_default', true)->value('public_id') ?? '';

    return view('widget-demo', ['chatbotId' => $chatbotId]);
})->name('widget.demo');

Route::prefix('admin')->middleware('admin.guard')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth:admin', 'admin.active'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'overview'])->name('overview');
        Route::get('/conversations', [ConversationsController::class, 'index'])->name('conversations');
        Route::get('/conversations/{conversation}', [ConversationsController::class, 'show'])->name('conversations.show');
        Route::post('/conversations/{conversation}/notes', [ConversationsController::class, 'addNote'])->name('conversations.notes');
        Route::get('/leads', [LeadsController::class, 'index'])->name('leads');
        Route::get('/leads/export', [LeadsController::class, 'exportCsv'])->name('leads.export');
        Route::get('/leads/{lead}', [LeadsController::class, 'show'])->name('leads.show');
        Route::patch('/leads/{lead}/status', [LeadsController::class, 'updateStatus'])->name('leads.status');
        Route::post('/leads/{lead}/notes', [LeadsController::class, 'addNote'])->name('leads.notes');
        Route::get('/knowledge', [KnowledgeBaseController::class, 'index'])->name('knowledge');
        Route::post('/knowledge', [KnowledgeBaseController::class, 'store'])->name('knowledge.store');
        Route::get('/knowledge/{knowledgeSource}', [KnowledgeBaseController::class, 'show'])->name('knowledge.show');
        Route::post('/knowledge/{knowledgeSource}/approve', [KnowledgeBaseController::class, 'approve'])->name('knowledge.approve');
        Route::post('/knowledge/{knowledgeSource}/reject', [KnowledgeBaseController::class, 'reject'])->name('knowledge.reject');
        Route::post('/knowledge/{knowledgeSource}/deactivate', [KnowledgeBaseController::class, 'deactivate'])->name('knowledge.deactivate');
        Route::delete('/knowledge/{knowledgeSource}', [KnowledgeBaseController::class, 'destroy'])->name('knowledge.destroy');
        Route::get('/crawler', [CrawlerController::class, 'index'])->name('crawler');
        Route::post('/crawler/crawl', [CrawlerController::class, 'crawl'])->name('crawler.crawl');
        Route::patch('/crawler/{website}/patterns', [CrawlerController::class, 'updatePatterns'])->name('crawler.patterns');
        Route::get('/settings', [ChatbotSettingsController::class, 'edit'])->name('settings');
        Route::patch('/settings', [ChatbotSettingsController::class, 'update'])->name('settings.update');
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
        Route::get('/analytics/export', [AnalyticsController::class, 'exportCsv'])->name('analytics.export');

        Route::get('/integrations', [IntegrationsController::class, 'index'])->name('integrations');
        Route::get('/security', [SecurityController::class, 'index'])->name('security');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/users/{adminUser}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
});
