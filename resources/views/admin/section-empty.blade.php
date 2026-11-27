@extends('admin.layouts.app')

@section('title', $title)

@section('breadcrumbs')
    @foreach ($breadcrumbs as $crumb)
        @if (! $loop->last && isset($crumb['url']))
            <a href="{{ $crumb['url'] }}" class="hover:text-mirage">{{ $crumb['label'] }}</a>
            <span class="text-mirage/35">/</span>
        @else
            <span class="font-medium text-mirage">{{ $crumb['label'] }}</span>
        @endif
    @endforeach
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-mirage">{{ $title }}</h1>
    </div>

    <div class="bg-white rounded-xl border border-wild-border p-10 text-center">
        <h2 class="text-base font-semibold text-mirage">{{ $emptyTitle }}</h2>
        <p class="mt-2 max-w-lg mx-auto text-sm text-mirage/75">{{ $emptyDescription }}</p>
        <p class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-wild-sand px-3 py-1 text-xs font-semibold text-mirage border border-wild-border">
            <span class="h-1.5 w-1.5 rounded-full bg-blaze" aria-hidden="true"></span>
            {{ $phaseNote }}
        </p>
    </div>
@endsection
