<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\KnowledgeSource;
use App\Models\Lead;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function overview(): View
    {
        return view('admin.overview', [
            'stats' => [
                'conversations' => Conversation::count(),
                'leads' => Lead::count(),
                'approved_knowledge' => KnowledgeSource::whereIn('status', ['approved', 'active'])->count(),
            ],
        ]);
    }

    public function conversations(): View
    {
        return view('admin.section-empty', [
            'title' => 'Conversations',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Conversations']],
            'emptyTitle' => 'No conversations recorded yet',
            'emptyDescription' => 'Visitor transcripts, session status, and internal admin notes will appear here once the conversation engine and widget are connected.',
            'phaseNote' => 'Scheduled for Phase 07 & Phase 08',
        ]);
    }

    public function leads(): View
    {
        return view('admin.section-empty', [
            'title' => 'Leads',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Leads']],
            'emptyTitle' => 'No project enquiries yet',
            'emptyDescription' => 'Consent-verified visitor enquiries, service interest, and export tools will appear here once lead capture is enabled.',
            'phaseNote' => 'Scheduled for Phase 09',
        ]);
    }

    public function knowledge(): View
    {
        return view('admin.section-empty', [
            'title' => 'Knowledge Base',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Knowledge Base']],
            'emptyTitle' => 'No approved knowledge sources',
            'emptyDescription' => 'Upload approved PDF, DOCX, TXT, or Markdown documents for security screening and administrator approval before indexing.',
            'phaseNote' => 'Scheduled for Phase 04',
        ]);
    }

    public function crawler(): View
    {
        return view('admin.section-empty', [
            'title' => 'Website Crawler',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Website Crawler']],
            'emptyTitle' => 'No crawl targets configured',
            'emptyDescription' => 'Configure approved public URLs and sitemaps with SSRF protections and manual review before indexing.',
            'phaseNote' => 'Scheduled for Phase 05',
        ]);
    }

    public function settings(): View
    {
        return view('admin.section-empty', [
            'title' => 'Chatbot Settings',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Chatbot Settings']],
            'emptyTitle' => 'Chatbot profile not configured',
            'emptyDescription' => 'Configure welcome copy, suggested prompts, allowed website origins, and widget appearance.',
            'phaseNote' => 'Scheduled for Phase 03 & Phase 08',
        ]);
    }

    public function analytics(): View
    {
        return view('admin.section-empty', [
            'title' => 'Analytics',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Analytics']],
            'emptyTitle' => 'No operational metrics yet',
            'emptyDescription' => 'Conversation volume, lead conversion, unanswered questions, and estimated API token usage will be calculated from real records.',
            'phaseNote' => 'Scheduled for Phase 10',
        ]);
    }

    public function integrations(): View
    {
        Gate::authorize('manage-integrations');

        return view('admin.section-empty', [
            'title' => 'Integrations',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Integrations']],
            'emptyTitle' => 'No external integrations active',
            'emptyDescription' => 'Server-side OpenAI Responses API, Vector Store sync status, and optional enquiry mail settings are managed here by Super Administrators.',
            'phaseNote' => 'Scheduled for Phase 06',
        ]);
    }

    public function security(): View
    {
        Gate::authorize('manage-security');

        return view('admin.section-empty', [
            'title' => 'Security',
            'breadcrumbs' => [['label' => 'Overview', 'url' => route('admin.overview')], ['label' => 'Security']],
            'emptyTitle' => 'Security & confidentiality controls active',
            'emptyDescription' => 'Session throttling, CSRF protection, private storage isolation, and role-based access control are active. Confidentiality regression checks will appear here in Phase 11.',
            'phaseNote' => 'Hardened in Phase 02–11',
        ]);
    }
}
