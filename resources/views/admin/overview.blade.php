@extends('admin.layouts.app')

@section('title', 'Overview')

@section('breadcrumbs')
    <span class="font-medium text-slate-900">Overview</span>
@endsection

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dashboard Overview</h1>
            <p class="mt-1 text-sm text-slate-600">Operational status for The Vision Tech AI Customer Support &amp; Sales Assistant.</p>
        </div>
    </div>

    {{-- Empty-state operational summary (no fabricated metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Conversations</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">0</p>
            <p class="mt-1 text-xs text-slate-500">No conversations recorded yet</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Project Leads</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">0</p>
            <p class="mt-1 text-xs text-slate-500">No enquiries submitted yet</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Approved Knowledge</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">0</p>
            <p class="mt-1 text-xs text-slate-500">No indexed sources yet</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Widget Status</p>
            <p class="mt-2 text-base font-semibold text-slate-900">Not connected</p>
            <p class="mt-1 text-xs text-slate-500">Embed scheduled for Phase 08 &amp; 12</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center">
        <h2 class="text-base font-semibold text-slate-900">Platform Foundation Ready</h2>
        <p class="mt-2 max-w-xl mx-auto text-sm text-slate-600">
            Admin authentication, role-based permissions, and audit logging are active. Real-time conversation, lead, and knowledge metrics will populate here as each module is connected.
        </p>
    </div>
@endsection
