@extends('admin.layouts.app')

@section('title', 'Admin Users')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-slate-900">Overview</a>
    <span class="text-slate-300">/</span>
    <span class="font-medium text-slate-900">Admin Users</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Admin Users</h1>
        <p class="mt-1 text-sm text-slate-600">Manage Super Administrator and Administrator accounts.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Name</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Last Sign-in (UTC)</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($admins as $adminUser)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-slate-900">{{ $adminUser->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $adminUser->email }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $adminUser->role->label() }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($adminUser->is_active)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800 border border-emerald-200">Active</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 border border-slate-200">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500 tabular-nums">
                                    {{ $adminUser->last_login_at ? $adminUser->last_login_at->format('Y-m-d H:i') : 'Never' }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if (auth('admin')->id() !== $adminUser->id)
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $adminUser) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-900">
                                                {{ $adminUser->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Current</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Add Administrator</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full name</label>
                    <input id="name" name="name" type="text" required value="{{ old('name') }}" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/15">
                </div>
                <div>
                    <label for="new_email" class="block text-sm font-medium text-slate-700 mb-1">Email address</label>
                    <input id="new_email" name="email" type="email" required value="{{ old('email') }}" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/15">
                </div>
                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                    <select id="role" name="role" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/15">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input id="new_password" name="password" type="password" required minlength="10" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/15">
                    <p class="mt-1 text-xs text-slate-500">Minimum 10 characters with mixed case and numbers.</p>
                </div>
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                    Create Administrator
                </button>
            </form>
        </div>
    </div>
@endsection
