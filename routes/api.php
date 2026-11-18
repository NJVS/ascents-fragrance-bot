<?php

use App\Http\Controllers\MetaWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/webhook/meta', [MetaWebhookController::class, 'verify'])->name('webhook.meta.verify');
Route::post('/webhook/meta', [MetaWebhookController::class, 'handle'])->name('webhook.meta.handle');

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'ascents-fragrance-bot',
        'timestamp' => now()->toIso8601String(),
    ], 200);
});
