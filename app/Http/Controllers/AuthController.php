<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    /**
     * Display the admin login view (GET /login).
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Handle standard email & password login (POST /login).
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || empty($user->password) || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'These credentials do not match our authorized administrator records.',
                ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    /**
     * Log the user out (POST /logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Redirect the user to the Facebook OAuth authentication page (GET /auth/facebook).
     */
    public function redirectToFacebook(): RedirectResponse
    {
        abort_unless(config('services.facebook.login_enabled'), 404);

        return Socialite::driver('facebook')
            ->scopes(['email', 'public_profile'])
            ->redirect();
    }

    /**
     * Obtain the user information from Facebook and verify invitation (GET /auth/facebook/callback).
     */
    public function handleFacebookCallback(Request $request): RedirectResponse
    {
        abort_unless(config('services.facebook.login_enabled'), 404);

        try {
            $facebookUser = Socialite::driver('facebook')->user();
        } catch (Throwable $e) {
            return redirect()
                ->route('login')
                ->with('oauth_error', 'Facebook authentication failed. Please try again.');
        }

        $email = $facebookUser->getEmail();

        if (empty($email)) {
            return redirect()
                ->route('login')
                ->with('oauth_error', 'Access denied. Your email has not been invited by an administrator.');
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()
                ->route('login')
                ->with('oauth_error', 'Access denied. Your email has not been invited by an administrator.');
        }

        $user->update([
            'facebook_id' => $facebookUser->getId(),
            'avatar' => $facebookUser->getAvatar() ?: $user->avatar,
            'status' => 'active',
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}

