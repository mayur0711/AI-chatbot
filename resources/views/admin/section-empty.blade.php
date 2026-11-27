@extends('admin.layouts.app')

@section('title', $title)

@section('breadcrumbs')
    @foreach ($breadcrumbs as $crumb)
        @if (! $loop->last && isset($crumb['url']))
            <a href="{{ $crumb['url'] }}" class="hover:text-slate-900">{{ $crumb['label'] }}</a>
            <span class="text-slate-300">/</span>
        @else
            <span class="font-medium text-slate-900">{{ $crumb['label'] }}</span>
        @endif
    @endforeach
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-10 text-center">
        <h2 class="text-base font-semibold text-slate-900">{{ $emptyTitle }}</h2>
        <p class="mt-2 max-w-lg mx-auto text-sm text-slate-600">{{ $emptyDescription }}</p>
        <p class="mt-4 inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 border border-slate-200">
            {{ $phaseNote }}
        </p>
    </div>
@endsection
