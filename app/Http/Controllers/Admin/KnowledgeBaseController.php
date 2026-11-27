<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKnowledgeDocumentRequest;
use App\Jobs\IndexKnowledgeSourceJob;
use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\KnowledgeSource;
use App\Services\Knowledge\KnowledgeIngestionService;
use App\Services\KnowledgeSourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', KnowledgeSource::class);

        $query = KnowledgeSource::query()
            ->with(['files', 'reviewer:id,name'])
            ->latest('updated_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', (string) $request->string('category'));
        }

        if ($request->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], (string) $request->string('q')).'%';
            $query->where('title', 'like', $term);
        }

        return view('admin.knowledge.index', [
            'sources' => $query->paginate(15)->withQueryString(),
            'filters' => $request->only(['status', 'category', 'q']),
            'categories' => $this->categories(),
            'statuses' => ['draft', 'extracting', 'screening', 'pending_review', 'approved', 'indexing', 'active', 'rejected', 'failed', 'deactivated'],
        ]);
    }

    public function store(StoreKnowledgeDocumentRequest $request, KnowledgeIngestionService $ingestion): RedirectResponse
    {
        Gate::authorize('create', KnowledgeSource::class);

        $chatbot = Chatbot::query()->where('is_default', true)->first()
            ?? Chatbot::query()->first();

        if (! $chatbot) {
            return redirect()->route('admin.knowledge')
                ->withErrors(['document' => 'No chatbot is configured yet. Run database seeders first.']);
        }

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();

        try {
            $source = $ingestion->ingestUpload(
                $chatbot,
                $request->file('document'),
                (string) $request->string('title'),
                (string) $request->string('category'),
                $actor,
            );
        } catch (RuntimeException $e) {
            return redirect()->route('admin.knowledge')
                ->withInput($request->except('document'))
                ->withErrors(['document' => $e->getMessage()]);
        }

        return redirect()->route('admin.knowledge.show', $source)
            ->with('status', 'Document uploaded to private storage and processed for review.');
    }

    public function show(KnowledgeSource $knowledgeSource): View
    {
        Gate::authorize('viewAny', KnowledgeSource::class);

        $knowledgeSource->load(['files', 'reviewer:id,name,email', 'storeAssignments']);

        $previewText = null;
        $file = $knowledgeSource->files->sortByDesc('id')->first();
        if ($file && $file->extracted_text_path && Storage::disk($file->disk)->exists($file->extracted_text_path)) {
            $previewText = Storage::disk($file->disk)->get($file->extracted_text_path);
        }

        return view('admin.knowledge.show', [
            'source' => $knowledgeSource,
            'file' => $file,
            'previewText' => $previewText,
        ]);
    }

    public function approve(KnowledgeSource $knowledgeSource, KnowledgeSourceService $service): RedirectResponse
    {
        Gate::authorize('approve', $knowledgeSource);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();

        try {
            $service->approve($knowledgeSource, $actor);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.knowledge.show', $knowledgeSource)
                ->withErrors(['approval' => $e->getMessage()]);
        }

        if (filled(config('services.openai.api_key'))) {
            IndexKnowledgeSourceJob::dispatch($knowledgeSource->id);
        }

        return redirect()->route('admin.knowledge.show', $knowledgeSource)
            ->with('status', 'Knowledge source approved and ready for Vector Store indexing.');
    }

    public function reject(Request $request, KnowledgeSource $knowledgeSource, KnowledgeSourceService $service): RedirectResponse
    {
        Gate::authorize('approve', $knowledgeSource);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $service->reject($knowledgeSource, $actor, $validated['rejection_reason']);

        return redirect()->route('admin.knowledge.show', $knowledgeSource)
            ->with('status', 'Knowledge source rejected and excluded from search.');
    }

    public function deactivate(KnowledgeSource $knowledgeSource, KnowledgeSourceService $service): RedirectResponse
    {
        Gate::authorize('approve', $knowledgeSource);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $service->deactivate($knowledgeSource, $actor);

        return redirect()->route('admin.knowledge.show', $knowledgeSource)
            ->with('status', 'Knowledge source deactivated and removed from active search.');
    }

    public function destroy(KnowledgeSource $knowledgeSource, KnowledgeSourceService $service): RedirectResponse
    {
        Gate::authorize('delete', $knowledgeSource);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $service->delete($knowledgeSource, $actor);

        return redirect()->route('admin.knowledge')
            ->with('status', 'Knowledge source and private files deleted.');
    }

    /**
     * @return array<string, string>
     */
    private function categories(): array
    {
        return [
            'services' => 'Services',
            'support' => 'Customer Support',
            'policies' => 'Customer Policies',
            'process' => 'Project Process',
            'case_studies' => 'Approved Case Studies',
            'testimonials' => 'Approved Testimonials',
            'pricing' => 'Pricing Guidelines',
            'faq' => 'FAQs',
            'contact' => 'Official Contact & Booking',
        ];
    }
}
