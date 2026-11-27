<!DOCTYPE html>
<html lang="en" class="h-full bg-wild-sand">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — The Vision Tech AI Assistant</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-wild-sand text-mirage antialiased" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
<a
    href="#main-content"
    class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-mirage focus:px-3.5 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:ring-2 focus:ring-blaze focus:outline-none"
>
    Skip to main content
</a>

@php
    /** @var \App\Models\Admin $currentAdmin */
    $currentAdmin = auth('admin')->user();
    $navPrimary = [
        ['label' => 'Overview', 'route' => 'admin.overview', 'icon' => 'home'],
        ['label' => 'Conversations', 'route' => 'admin.conversations', 'icon' => 'chat'],
        ['label' => 'Leads', 'route' => 'admin.leads', 'icon' => 'inbox'],
        ['label' => 'Knowledge Base', 'route' => 'admin.knowledge', 'icon' => 'book'],
        ['label' => 'Website Crawler', 'route' => 'admin.crawler', 'icon' => 'globe'],
        ['label' => 'Chatbot Settings', 'route' => 'admin.settings', 'icon' => 'sliders'],
        ['label' => 'Analytics', 'route' => 'admin.analytics', 'icon' => 'chart'],
    ];
    $navPrivileged = [
        ['label' => 'Integrations', 'route' => 'admin.integrations', 'gate' => 'manage-integrations', 'icon' => 'plug'],
        ['label' => 'Security', 'route' => 'admin.security', 'gate' => 'manage-security', 'icon' => 'shield'],
        ['label' => 'Admin Users', 'route' => 'admin.users.index', 'gate' => 'manage-admins', 'icon' => 'users'],
        ['label' => 'Activity Logs', 'route' => 'admin.activity-logs.index', 'gate' => 'view-activity-logs', 'icon' => 'list'],
    ];
@endphp

<div class="min-h-full flex">
    {{-- Mobile backdrop --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-40 bg-mirage/60 lg:hidden"
        @click="sidebarOpen = false"
        aria-hidden="true"
    ></div>

    {{-- Mirage Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-50 w-64 bg-mirage text-wild-sand flex flex-col transition-transform duration-200 ease-out lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0 border-r border-mirage-light"
        aria-label="Admin navigation"
    >
        <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
            <a href="{{ route('admin.overview') }}" class="flex items-center gap-2.5 focus:outline-none focus:ring-2 focus:ring-blaze rounded-md">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blaze text-mirage text-xs font-bold tracking-tight">VT</span>
                <div class="leading-tight">
                    <span class="block text-sm font-semibold text-white">The Vision Tech</span>
                    <span class="block text-xs text-wild-sand/70">AI Assistant Admin</span>
                </div>
            </a>
            <button
                type="button"
                class="lg:hidden rounded-md p-1.5 text-wild-sand/70 hover:text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-blaze"
                @click="sidebarOpen = false"
                aria-label="Close navigation"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-wild-sand/50">Operations</p>
                <ul class="space-y-1">
                    @foreach ($navPrimary as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                @click="sidebarOpen = false"
                                class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-blaze {{ $active ? 'bg-blaze text-mirage font-semibold shadow-xs' : 'text-wild-sand/85 hover:bg-mirage-light hover:text-white' }}"
                                @if ($active) aria-current="page" @endif
                            >
                                @include('admin.partials.nav-icon', ['icon' => $item['icon']])
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($currentAdmin->isSuperAdmin())
                <div>
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-wild-sand/50">Administration</p>
                    <ul class="space-y-1">
                        @foreach ($navPrivileged as $item)
                            @can($item['gate'])
                                @php $active = request()->routeIs($item['route']); @endphp
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @click="sidebarOpen = false"
                                        class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-blaze {{ $active ? 'bg-blaze text-mirage font-semibold shadow-xs' : 'text-wild-sand/85 hover:bg-mirage-light hover:text-white' }}"
                                        @if ($active) aria-current="page" @endif
                                    >
                                        @include('admin.partials.nav-icon', ['icon' => $item['icon']])
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endcan
                        @endforeach
                    </ul>
                </div>
            @endif
        </nav>

        <div class="p-4 border-t border-white/10 space-y-1.5 text-xs text-wild-sand/70">
            <div class="flex items-center justify-between">
                <span>Environment</span>
                <span class="font-medium text-white uppercase">{{ app()->environment() }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span>Timestamps</span>
                <span class="font-medium text-white">UTC</span>
            </div>
        </div>
    </aside>

    {{-- Main column --}}
    <div class="flex-1 min-w-0 flex flex-col">
        {{-- Sticky top bar --}}
        <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-xs border-b border-wild-border px-4 sm:px-6 lg:px-8 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    class="lg:hidden rounded-md p-2 text-mirage/80 hover:text-mirage hover:bg-wild-sand focus:outline-none focus:ring-2 focus:ring-blaze"
                    @click="sidebarOpen = true"
                    aria-label="Open navigation"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-mirage/70 truncate">
                    @yield('breadcrumbs')
                </nav>
            </div>

            <div class="relative flex items-center gap-3" x-data="{ open: false }">
                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-wild-sand text-mirage border border-wild-border">
                    {{ $currentAdmin->role->label() }}
                </span>

                <button
                    type="button"
                    @click="open = !open"
                    @keydown.escape.window="open = false"
                    class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-sm font-medium text-mirage hover:bg-wild-sand focus:outline-none focus:ring-2 focus:ring-blaze"
                    aria-haspopup="true"
                    :aria-expanded="open.toString()"
                >
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-mirage text-white text-xs font-semibold">
                        {{ strtoupper(substr($currentAdmin->name, 0, 1)) }}
                    </span>
                    <span class="hidden md:inline truncate max-w-[140px]">{{ $currentAdmin->name }}</span>
                    <svg class="h-4 w-4 text-mirage/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    @click.outside="open = false"
                    x-transition
                    class="absolute right-0 top-full mt-2 w-56 rounded-lg bg-white border border-wild-border shadow-sm py-1.5 z-50"
                    role="menu"
                >
                    <div class="px-3.5 py-2 border-b border-wild-sand">
                        <p class="text-sm font-medium text-mirage truncate">{{ $currentAdmin->name }}</p>
                        <p class="text-xs text-mirage/65 truncate">{{ $currentAdmin->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="w-full text-left px-3.5 py-2 text-sm text-mirage hover:bg-wild-sand focus:outline-none focus:bg-wild-sand"
                            role="menuitem"
                        >
                            Sign out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Page content --}}
        <main id="main-content" tabindex="-1" class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto focus:outline-none">
            @if (session('status'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    class="mb-6 flex items-center justify-between gap-3 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-950"
                    role="status"
                >
                    <span>{{ session('status') }}</span>
                    <button type="button" @click="show = false" class="text-emerald-800 hover:text-emerald-950 focus:outline-none" aria-label="Dismiss status">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    class="mb-6 flex items-start justify-between gap-3 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-950"
                    role="alert"
                >
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" @click="show = false" class="text-red-800 hover:text-red-950 focus:outline-none shrink-0" aria-label="Dismiss error">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
