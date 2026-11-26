@props([
    'title' => 'áscents FRAGRANCE',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-stone-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>{{ $title }} | áscents FRAGRANCE</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full text-stone-900 antialiased selection:bg-amber-200 selection:text-stone-900">
    <a href="#main-content" class="skip-link visually-hidden">Skip to main content</a>

    <!-- Centralized polite live region fallback for toast/status announcements -->
    <p class="visually-hidden">Status announcements</p>
    <div id="app-live-region" class="visually-hidden" aria-live="polite" aria-atomic="true"></div>

    <header class="bg-stone-950 text-stone-100 border-b border-stone-800 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <div class="flex items-center gap-3.5">
                    <a href="{{ route('dashboard') }}" class="shrink-0">
                        <img
                            src="{{ asset('images/brand/ascents-logo.png') }}"
                            alt="áscents FRAGRANCE"
                            width="1024"
                            height="353"
                            class="h-9 w-auto object-contain brightness-0 invert"
                        />
                    </a>
                    <div class="hidden sm:block border-l border-stone-800 pl-3.5">
                        <span class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-stone-800 text-amber-300 border border-stone-700">
                            Meta Business Suite AI
                        </span>
                        <p class="text-[11px] text-stone-400 mt-0.5">
                            Graph API v21.0 + Gemini 3.5 Flash-Lite
                        </p>
                    </div>
                </div>

                <nav aria-label="Primary" class="hidden sm:flex items-center gap-1 text-xs font-medium">
                    <a
                        href="{{ route('dashboard') }}"
                        @if(request()->routeIs('dashboard')) aria-current="page" @endif
                        class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('dashboard') ? 'bg-stone-800 text-amber-300 border border-stone-700' : 'text-stone-300 hover:text-white hover:bg-stone-900' }}"
                    >
                        Bot Dashboard
                    </a>
                    <a
                        href="{{ route('team') }}"
                        @if(request()->routeIs('team', 'admins')) aria-current="page" @endif
                        class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('team', 'admins') ? 'bg-stone-800 text-amber-300 border border-stone-700' : 'text-stone-300 hover:text-white hover:bg-stone-900' }}"
                    >
                        App Roles / Team
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-2.5 text-xs">
                <a
                    href="{{ url('/privacy-policy') }}"
                    target="_blank"
                    rel="noopener"
                    class="hidden lg:inline-block px-3 py-1.5 rounded-lg bg-stone-900 hover:bg-stone-800 border border-stone-800 text-stone-300 transition"
                >
                    Privacy Policy<span class="visually-hidden"> (opens in new tab)</span>
                </a>
                <div class="hidden xl:block px-3 py-1.5 rounded-lg bg-stone-900 border border-stone-800 font-mono text-stone-300">
                    Webhook: <span class="text-amber-400">{{ url('/api/webhook/meta') }}</span>
                </div>

                @auth
                    <span class="hidden md:inline text-stone-400 px-1">
                        {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-stone-900 hover:bg-stone-800 border border-stone-800 text-stone-300 transition cursor-pointer">
                            Sign Out
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 focus:outline-none">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
