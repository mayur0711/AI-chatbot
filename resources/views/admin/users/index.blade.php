@extends('admin.layouts.app')

@section('title', 'Admin Users')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Admin Users</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-mirage">Admin Users</h1>
        <p class="mt-1 text-sm text-mirage/70">Manage Super Administrator and Administrator accounts.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-wild-border text-sm">
                    <thead class="bg-wild-sand/70 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                        <tr>
                            <th class="px-5 py-3">Name</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Last Sign-in (UTC)</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wild-sand bg-white">
                        @forelse ($admins as $adminUser)
                            <tr class="hover:bg-wild-sand/40">
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-mirage">{{ $adminUser->name }}</div>
                                    <div class="text-xs text-mirage/65">{{ $adminUser->email }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-mirage/85">{{ $adminUser->role->label() }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($adminUser->is_active)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-900 border border-emerald-200">Active</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-wild-sand px-2.5 py-0.5 text-xs font-medium text-mirage/75 border border-wild-border">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-mirage/65 tabular-nums">
                                    {{ $adminUser->last_login_at ? $adminUser->last_login_at->format('Y-m-d H:i') : 'Never' }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if (auth('admin')->id() !== $adminUser->id)
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $adminUser) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-md border border-wild-border bg-white px-2.5 py-1 text-xs font-medium text-mirage hover:bg-wild-sand focus:outline-none focus:ring-2 focus:ring-blaze">
                                                {{ $adminUser->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-mirage/50">Current</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-mirage/65">No administrators found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-6">
            <h2 class="text-base font-semibold text-mirage mb-4">Add Administrator</h2>
            <form
                method="POST"
                action="{{ route('admin.users.store') }}"
                class="space-y-4"
                x-data="{ showPassword: false, submitting: false }"
                @submit="submitting = true"
            >
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-mirage mb-1">Full name</label>
                    <input id="name" name="name" type="text" required value="{{ old('name') }}" class="block w-full rounded-lg border {{ $errors->has('name') ? 'border-red-400' : 'border-wild-border' }} px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                    @error('name')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="new_email" class="block text-sm font-medium text-mirage mb-1">Email address</label>
                    <input id="new_email" name="email" type="email" required value="{{ old('email') }}" class="block w-full rounded-lg border {{ $errors->has('email') ? 'border-red-400' : 'border-wild-border' }} px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                    @error('email')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="role" class="block text-sm font-medium text-mirage mb-1">Role</label>
                    <select id="role" name="role" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="new_password" class="block text-sm font-medium text-mirage mb-1">Password</label>
                    <div class="relative">
                        <input id="new_password" name="password" :type="showPassword ? 'text' : 'password'" required minlength="10" class="block w-full rounded-lg border {{ $errors->has('password') ? 'border-red-400' : 'border-wild-border' }} pl-3 pr-10 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            :aria-pressed="showPassword.toString()"
                            class="absolute inset-y-0 right-0 flex items-center px-2.5 text-mirage/60 hover:text-mirage focus:outline-none focus:text-blaze"
                        >
                            <svg x-show="!showPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-mirage/65">Minimum 10 characters with mixed case and numbers.</p>
                    @error('password')
                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full rounded-lg bg-mirage px-4 py-2 text-sm font-semibold text-white hover:bg-mirage-light disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blaze focus:ring-offset-2 transition-colors"
                >
                    <span x-show="!submitting">Create Administrator</span>
                    <span x-show="submitting" x-cloak>Creating…</span>
                </button>
            </form>
        </div>
    </div>
@endsection
