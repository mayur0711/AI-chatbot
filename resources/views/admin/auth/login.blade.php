<!DOCTYPE html>
<html lang="en" class="h-full bg-wild-sand">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in — The Vision Tech AI Assistant</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-wild-sand flex items-center justify-center px-4 py-12 text-mirage antialiased">
    <main class="w-full max-w-md">
        <div class="mb-6 flex items-center gap-3">
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-mirage text-blaze text-sm font-bold tracking-tight border border-mirage-light">VT</span>
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-mirage">The Vision Tech Admin</h1>
                <p class="text-sm text-mirage/75">Sign in to manage the AI assistant platform.</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-wild-border shadow-sm overflow-hidden">
            <div class="h-1.5 bg-blaze" aria-hidden="true"></div>
            <div class="p-6 sm:p-8">
                @if ($errors->any())
                    <div class="mb-5 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-950" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('admin.login.submit') }}"
                    class="space-y-5"
                    x-data="{ showPassword: false, submitting: false }"
                    @submit="submitting = true"
                >
                    @csrf

                    <div class="hidden" aria-hidden="true">
                        <label for="company_website">Company Website</label>
                        <input id="company_website" name="company_website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-mirage mb-1.5">Email address</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            @error('email') aria-invalid="true" @enderror
                            class="block w-full rounded-lg border {{ $errors->has('email') ? 'border-red-400' : 'border-wild-border' }} bg-white px-3.5 py-2.5 text-sm text-mirage placeholder:text-mirage/45 focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25"
                            placeholder="admin@thevisiontech.com"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-mirage mb-1.5">Password</label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                class="block w-full rounded-lg border border-wild-border bg-white pl-3.5 pr-11 py-2.5 text-sm text-mirage placeholder:text-mirage/45 focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                :aria-pressed="showPassword.toString()"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-mirage/60 hover:text-mirage focus:outline-none focus:text-blaze"
                            >
                                <svg x-show="!showPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 text-sm text-mirage/80 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                class="h-4 w-4 rounded border-wild-border text-blaze focus:ring-blaze"
                            >
                            <span>Keep me signed in</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full rounded-lg bg-mirage px-4 py-2.5 text-sm font-semibold text-white hover:bg-mirage-light disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-blaze focus:ring-offset-2 transition-colors"
                    >
                        <span x-show="!submitting">Sign in</span>
                        <span x-show="submitting" x-cloak>Signing in…</span>
                    </button>
                </form>

                @if (! $mailConfigured)
                    <p class="mt-5 pt-4 border-t border-wild-sand text-xs leading-relaxed text-mirage/65">
                        Password reset via email is disabled while outbound mail is unconfigured. Contact a Super Administrator for account recovery.
                    </p>
                @endif
            </div>
        </div>
    </main>
</body>
</html>
