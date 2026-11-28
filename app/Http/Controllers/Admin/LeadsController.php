<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Lead;
use App\Services\AdminActivityLogger;
use App\Services\LeadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadsController extends Controller
{
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'converted' => 'Converted',
        'not_interested' => 'Not interested',
        'closed' => 'Closed',
    ];

    public const TIERS = [
        'hot' => 'Hot',
        'warm' => 'Warm',
        'general' => 'General',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lead::class);

        $leads = $this->filteredQuery($request)
            ->with('conversation:id,public_id')
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'statuses' => self::STATUSES,
            'tiers' => self::TIERS,
            'filters' => $request->only(['status', 'tier', 'service', 'q']),
        ]);
    }

    public function show(Lead $lead): View
    {
        Gate::authorize('viewAny', Lead::class);

        $lead->load([
            'conversation:id,public_id,status',
            'adminNotes' => fn ($q) => $q->with('admin:id,name')->latest('id'),
        ]);

        return view('admin.leads.show', [
            'lead' => $lead,
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Lead $lead, LeadService $service): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(self::STATUSES))],
        ]);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $service->updateStatus($lead, $validated['status'], $actor);

        return redirect()->route('admin.leads.show', $lead)
            ->with('status', 'Lead status updated.');
    }

    public function addNote(Request $request, Lead $lead, AdminActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $lead->adminNotes()->create([
            'admin_id' => $actor->id,
            'body' => $validated['body'],
        ]);

        $logger->log($actor, 'lead.note_added', Lead::class, $lead->id);

        return redirect()->route('admin.leads.show', $lead)
            ->with('status', 'Internal note added.');
    }

    public function exportCsv(Request $request, AdminActivityLogger $logger): StreamedResponse
    {
        Gate::authorize('export', Lead::class);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $leads = $this->filteredQuery($request)->latest('created_at')->get();

        $logger->log($actor, 'lead.exported_csv', Lead::class, null, [
            'count' => $leads->count(),
        ], $request);

        return response()->streamDownload(function () use ($leads): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'ID', 'Name', 'Email', 'Phone', 'Business', 'Website',
                'Service', 'Requirements', 'Budget', 'Timeline',
                'Consent Accepted', 'Consent Version', 'Consented At (UTC)',
                'Status', 'Source', 'Created At (UTC)',
            ]);

            foreach ($leads as $lead) {
                fputcsv($out, [
                    $lead->id,
                    $this->safeCsvCell($lead->name),
                    $this->safeCsvCell($lead->email),
                    $this->safeCsvCell((string) $lead->phone),
                    $this->safeCsvCell((string) $lead->business_name),
                    $this->safeCsvCell((string) $lead->website_url),
                    $this->safeCsvCell($lead->interested_service),
                    $this->safeCsvCell($lead->requirements),
                    $this->safeCsvCell((string) $lead->budget_range),
                    $this->safeCsvCell((string) $lead->expected_timeline),
                    $lead->consent_accepted ? 'Yes' : 'No',
                    $this->safeCsvCell($lead->consent_version),
                    $lead->consented_at?->toIso8601String() ?? '',
                    $this->safeCsvCell($lead->status),
                    $this->safeCsvCell($lead->source),
                    $lead->created_at?->toIso8601String() ?? '',
                ]);
            }

            fclose($out);
        }, 'visiontech-leads-'.now('UTC')->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = Lead::query();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('tier')) {
            $query->where('qualification_tier', (string) $request->string('tier'));
        }

        if ($request->filled('service')) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], (string) $request->string('service')).'%';
            $query->where('interested_service', 'like', $term);
        }

        if ($request->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], (string) $request->string('q')).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('business_name', 'like', $term);
            });
        }

        return $query;
    }

    private function safeCsvCell(string $value): string
    {
        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
