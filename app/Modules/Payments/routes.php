<?php

use App\Modules\Payments\Http\Controllers\ReturnController;
use App\Modules\Payments\Http\Controllers\WebhookController;
use App\Modules\Payments\Http\Controllers\ReturnController;
use Illuminate\Support\Facades\Route;

// Payments team - Payments

Route::post('/payments/webhook', WebhookController::class)->name('payments.webhook');

Route::middleware('auth')->group(function () {
    Route::get('/payments/success', [ReturnController::class, 'success'])->name('payments.success');
    Route::get('/payments/failed', [ReturnController::class, 'failed'])->name('payments.failed');
});
