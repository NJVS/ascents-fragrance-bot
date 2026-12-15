@props([
    'title' => 'áscents FRAGRANCE',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-surface">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>{{ $title }} | áscents FRAGRANCE</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Mono:wght@400;500;600&family=Wix+Madefor+Display:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-surface text-on-surface font-sans antialiased selection:bg-amber-container selection:text-on-surface">
    <a href="#main-content" class="skip-link visually-hidden">Skip to main content</a>

    <!-- Centralized polite live region fallback for toast/status announcements -->
    <p class="visually-hidden">Status announcements</p>
    <div id="app-live-region" class="visually-hidden" aria-live="polite" aria-atomic="true"></div>

    <header class="bg-surface-card border-b border-outline-variant sticky top-0 z-30">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <!-- Brand Wordmark + AI Inbox Badge -->
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0 group">
                    <span class="w-8 h-8 rounded-full bg-espresso text-on-espresso inline-flex items-center justify-center font-display text-xs font-semibold shrink-0" aria-hidden="true">á</span>
                    <img
                        src="{{ asset('images/brand/ascents-logo.png') }}"
                        alt="áscents FRAGRANCE"
                        width="1024"
                        height="353"
                        class="h-7 w-auto object-contain opacity-95 group-hover:opacity-100 transition"
                    />
                </a>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container border border-outline-variant text-[11px] font-semibold uppercase tracking-wide text-on-surface-variant">
                    AI Inbox
                </span>
            </div>

            <!-- Top Navigation Links (44px accessible touch targets) -->
            <div class="flex items-center gap-1.5 sm:gap-2">
                <nav aria-label="Primary" class="flex items-center gap-1">
                    <a
                        href="{{ route('dashboard') }}"
                        @if(request()->routeIs('dashboard')) aria-current="page" @endif
                        class="inline-flex items-center min-h-[44px] px-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'text-on-surface bg-surface-container' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}"
                    >
                        Dashboard
                    </a>
                    <a
                        href="{{ route('team') }}"
                        @if(request()->routeIs('team', 'admins')) aria-current="page" @endif
                        class="inline-flex items-center min-h-[44px] px-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('team', 'admins') ? 'text-on-surface bg-surface-container' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}"
                    >
                        Team
                    </a>
                    <a
                        href="{{ url('/privacy-policy') }}"
                        target="_blank"
                        rel="noopener"
                        class="hidden md:inline-flex items-center min-h-[44px] px-3 rounded-xl text-sm font-medium text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition"
                    >
                        Privacy<span class="visually-hidden"> Policy (opens in new tab)</span>
                    </a>
                </nav>

                @auth
                    <span class="hidden lg:inline-flex items-center text-xs font-mono text-on-surface-variant px-2 border-l border-outline-variant">
                        {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center min-h-[44px] px-3 rounded-xl text-sm font-medium text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition cursor-pointer"
                        >
                            Sign Out
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 sm:py-8 focus:outline-none">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
