<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-surface">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>Admin Login | áscents FRAGRANCE</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Mono:wght@400;500;600&family=Wix+Madefor+Display:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-surface text-on-surface font-sans antialiased">
    <main id="main-content" class="w-full">
        <div class="sm:mx-auto sm:w-full sm:max-w-md text-center px-4">
            <h1 class="flex justify-center">
                <img
                    src="{{ asset('images/brand/ascents-logo.png') }}"
                    alt="áscents FRAGRANCE"
                    width="1024"
                    height="353"
                    class="h-14 w-auto object-contain"
                />
            </h1>
            <p class="mt-2.5 text-xs text-on-surface-variant">
                Meta Business Suite AI Inbox &bull; Admin Portal
            </p>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4 sm:px-0">
            <div class="bg-surface-card py-8 px-6 shadow-xs rounded-2xl border border-outline-variant sm:px-10 space-y-6">
                @if (session('oauth_error'))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 flex items-start gap-2.5" role="alert">
                        <svg aria-hidden="true" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
                <form method="POST" action="{{ route('login.submit') }}" aria-label="Sign in" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-stone-700 mb-1.5">
                            Email Address
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="username"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            enterkeyhint="next"
                            required
                            autofocus
                            value="{{ old('email') }}"
                            placeholder="admin@ascentsfragrance.com"
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-base sm:text-sm text-stone-900 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                        />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-stone-700">
                                Password
                            </label>
                            <button
                                type="button"
                                id="toggle-password"
                                aria-controls="password"
                                aria-pressed="false"
                                class="text-xs font-medium text-stone-600 hover:text-stone-900 underline cursor-pointer"
                            >
                                Show password
                            </button>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            enterkeyhint="done"
                            required
                            placeholder="••••••••"
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-base sm:text-sm text-stone-900 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                        />
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label for="remember" class="inline-flex items-center gap-2 text-stone-600 cursor-pointer py-1">
                            <input id="remember" type="checkbox" name="remember" class="rounded border-stone-300 text-amber-600 focus:ring-amber-600" />
                            <span>Remember me</span>
                        </label>
                        <span class="text-stone-500">Invite-only access</span>
                    </div>

                    <button
                        type="submit"
                        class="w-full flex justify-center items-center rounded-xl bg-primary hover:bg-primary-hover px-4 py-2.5 min-h-[44px] text-sm font-medium text-white shadow-2xs transition cursor-pointer"
                    >
                        Sign In to Dashboard
                    </button>
                </form>

                @if(config('services.facebook.login_enabled'))
                    <!-- "Or" Divider -->
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center" aria-hidden="true">
                            <div class="w-full border-t border-stone-200"></div>
                        </div>
                        <div class="relative flex justify-center text-xs uppercase">
                            <span class="bg-white px-3 text-stone-500 font-medium tracking-wider">Or</span>
                        </div>
                    </div>

                    <!-- Continue with Facebook Button (Meta Styled) -->
                    <div>
                        <a
                            href="{{ route('auth.facebook') }}"
                            class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] px-4 py-2.5 min-h-11 text-xs font-semibold text-white shadow-xs transition"
                        >
                            <svg aria-hidden="true" class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                            <span>Continue with Facebook</span>
                        </a>
                    </div>
                @endif
            </div>

            <footer class="mt-6 text-center text-xs text-stone-500">
                <a href="{{ route('privacy-policy') }}" class="hover:text-stone-700 underline">Privacy Policy</a>
                &bull; &copy; {{ now()->year }} áscents FRAGRANCE
            </footer>
        </div>
    </main>

    <script type="module">
        const toggleButton = document.getElementById('toggle-password');
        const passwordInput = document.getElementById('password');
        if (toggleButton && passwordInput) {
            toggleButton.addEventListener('click', () => {
                const show = passwordInput.type === 'password';
                passwordInput.type = show ? 'text' : 'password';
                toggleButton.setAttribute('aria-pressed', String(show));
                toggleButton.textContent = show ? 'Hide password' : 'Show password';
            });
        }
    </script>
</body>
</html>
