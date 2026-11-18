<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-stone-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>App Roles &amp; Team &mdash; áscents FRAGRANCE</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    @livewireStyles
</head>
<body class="min-h-full text-stone-900 antialiased selection:bg-amber-200 selection:text-stone-900">
    <!-- Top Navigation Bar -->
    <header class="bg-stone-950 text-stone-100 border-b border-stone-800 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-stone-950 font-serif font-bold text-lg shadow-sm">
                        á
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold tracking-wide text-sm text-white">áscents FRAGRANCE</span>
                            <span class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-stone-800 text-amber-300 border border-stone-700">
                                Meta Business Suite AI
                            </span>
                        </div>
                        <p class="text-[11px] text-stone-400">
                            Custom Perfume &amp; Homespray Booth Concierge &bull; Graph API v21.0 + Gemini 3.5 Flash-Lite
                        </p>
                    </div>
                </div>

                <nav class="hidden sm:flex items-center gap-1 text-xs font-medium">
                    <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-lg text-stone-300 hover:text-white hover:bg-stone-900 transition">
                        Bot Dashboard
                    </a>
                    <a href="{{ route('team') }}" class="px-3 py-1.5 rounded-lg bg-stone-800 text-amber-300 border border-stone-700">
                        App Roles / Team
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-3 text-xs">
                @auth
                    <span class="hidden md:inline text-stone-400">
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

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <livewire:admin-management />
    </main>

    @livewireScripts
</body>
</html>

