<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-stone-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login &mdash; áscents FRAGRANCE</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-full flex flex-col justify-center py-12 sm:px-6 lg:px-8 text-stone-900 antialiased">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="mx-auto w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-stone-950 font-serif font-bold text-2xl shadow-md">
            á
        </div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-stone-900">
            áscents FRAGRANCE
        </h1>
        <p class="mt-1 text-xs text-stone-500">
            Meta Business Suite AI Concierge &bull; Admin Portal
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4 sm:px-0">
        <div class="bg-white py-8 px-6 shadow-sm rounded-2xl border border-stone-200/80 sm:px-10 space-y-6">
            @if (session('oauth_error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 flex items-start gap-2.5" role="alert">
                    <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="font-semibold">Authentication Error</p>
                        <p class="mt-0.5">{{ session('oauth_error') }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800" role="alert">
                    <p class="font-semibold">{{ $errors->first() }}</p>
                </div>
            @endif

            <!-- Standard Email & Password Form -->
            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-stone-700 mb-1.5">
                        Email Address
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        autofocus
                        value="{{ old('email') }}"
                        placeholder="admin@ascentsfragrance.com"
                        class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                    />
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-stone-700 mb-1.5">
                        Password
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                    />
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-stone-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-stone-300 text-amber-600 focus:ring-amber-600" />
                        <span>Remember me</span>
                    </label>
                    <span class="text-stone-400">Invite-only access</span>
                </div>

                <button
                    type="submit"
                    class="w-full flex justify-center items-center rounded-xl bg-stone-900 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-stone-800 focus:outline-none focus:ring-2 focus:ring-stone-900 focus:ring-offset-2 transition cursor-pointer"
                >
                    Sign In to Dashboard
                </button>
            </form>

            <!-- "Or" Divider -->
            <div class="relative">
                <div class="absolute inset-0 flex items-center" aria-hidden="true">
                    <div class="w-full border-t border-stone-200"></div>
                </div>
                <div class="relative flex justify-center text-xs uppercase">
                    <span class="bg-white px-3 text-stone-400 font-medium tracking-wider">Or</span>
                </div>
            </div>

            <!-- Continue with Facebook Button (Meta Styled) -->
            <div>
                <a
                    href="{{ route('auth.facebook') }}"
                    class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] px-4 py-2.5 text-xs font-semibold text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-[#1877F2] focus:ring-offset-2 transition"
                >
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    <span>Continue with Facebook</span>
                </a>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-stone-400">
            <a href="{{ route('privacy-policy') }}" class="hover:text-stone-600 underline">Privacy Policy</a>
            &bull; &copy; {{ now()->year }} áscents FRAGRANCE
        </p>
    </div>
</body>
</html>

