<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — The Vision Tech AI Assistant</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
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
        class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"
        @click="sidebarOpen = false"
        aria-hidden="true"
    ></div>

    {{-- Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto"
        aria-label="Admin navigation"
    >
        <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200 shrink-0">
            <a href="{{ route('admin.overview') }}" class="flex items-center gap-2.5 focus:outline-none focus:ring-2 focus:ring-slate-900 rounded-md">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-slate-900 text-white text-xs font-semibold tracking-tight">VT</span>
                <div class="leading-tight">
                    <span class="block text-sm font-semibold text-slate-900">The Vision Tech</span>
                    <span class="block text-xs text-slate-500">AI Assistant Admin</span>
                </div>
            </a>
            <button
                type="button"
                class="lg:hidden rounded-md p-1.5 text-slate-500 hover:text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-900"
                @click="sidebarOpen = false"
                aria-label="Close navigation"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
            <div>
                <p class="px-3 mb-2 text-[11px] font-medium uppercase tracking-wider text-slate-400">Operations</p>
                <ul class="space-y-1">
                    @foreach ($navPrimary as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-slate-900 {{ $active ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}"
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
                    <p class="px-3 mb-2 text-[11px] font-medium uppercase tracking-wider text-slate-400">Administration</p>
                    <ul class="space-y-1">
                        @foreach ($navPrivileged as $item)
                            @can($item['gate'])
                                @php $active = request()->routeIs($item['route']); @endphp
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-slate-900 {{ $active ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}"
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

        <div class="p-4 border-t border-slate-200 text-xs text-slate-500">
            <div class="flex items-center justify-between">
                <span>Environment</span>
                <span class="font-medium text-slate-700 uppercase">{{ app()->environment() }}</span>
            </div>
        </div>
    </aside>

    {{-- Main column --}}
    <div class="flex-1 min-w-0 flex flex-col">
        {{-- Top bar --}}
        <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    class="lg:hidden rounded-md p-2 text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-900"
                    @click="sidebarOpen = true"
                    aria-label="Open navigation"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-slate-500 truncate">
                    @yield('breadcrumbs')
                </nav>
            </div>

            <div class="relative flex items-center gap-3" x-data="{ open: false }">
                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $currentAdmin->role->label() }}
                </span>

                <button
                    type="button"
                    @click="open = !open"
                    @keydown.escape.window="open = false"
                    class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-900"
                    aria-haspopup="true"
                    :aria-expanded="open.toString()"
                >
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-slate-700 text-xs font-semibold">
                        {{ strtoupper(substr($currentAdmin->name, 0, 1)) }}
                    </span>
                    <span class="hidden md:inline truncate max-w-[140px]">{{ $currentAdmin->name }}</span>
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    @click.outside="open = false"
                    x-transition
                    class="absolute right-0 top-full mt-2 w-56 rounded-lg bg-white border border-slate-200 shadow-sm py-1.5 z-50"
                    role="menu"
                >
                    <div class="px-3.5 py-2 border-b border-slate-100">
                        <p class="text-sm font-medium text-slate-900 truncate">{{ $currentAdmin->name }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $currentAdmin->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="w-full text-left px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:bg-slate-50"
                            role="menuitem"
                        >
                            Sign out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Page content --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @if (session('status'))
                <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
