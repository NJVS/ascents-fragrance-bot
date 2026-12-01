<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConversationThreadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Endpoints (Meta App Review & Keep-Alive Health Check)
|--------------------------------------------------------------------------
*/
Route::view('/privacy-policy', 'privacy-policy')->name('privacy-policy');

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'ascents-fragrance-bot',
        'timestamp' => now()->toIso8601String(),
    ], 200);
})->name('health');

/*
|--------------------------------------------------------------------------
| Authentication & Facebook OAuth (Public Registration Disabled)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
});

Route::get('/auth/facebook', [AuthController::class, 'redirectToFacebook'])->name('auth.facebook');
Route::get('/auth/facebook/callback', [AuthController::class, 'handleFacebookCallback'])->name('auth.facebook.callback');

/*
|--------------------------------------------------------------------------
| Protected Admin & Developer Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::redirect('/', '/dashboard');
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/team', 'team')->name('team');
    Route::view('/admins', 'team')->name('admins');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Lightweight JSON endpoints for instant client-cached thread viewing (with AbortController support)
    Route::get('/conversations/{conversation}/messages', [ConversationThreadController::class, 'show'])->name('conversations.messages');
    Route::post('/conversations/{conversation}/sync-meta', [ConversationThreadController::class, 'syncMeta'])->name('conversations.sync-meta');
    Route::post('/conversations/{conversation}/older-messages', [ConversationThreadController::class, 'olderMessages'])->name('conversations.older-messages');
    Route::post('/conversations/{conversation}/sync-profile', [ConversationThreadController::class, 'syncProfile'])->name('conversations.sync-profile');
});
