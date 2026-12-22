<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/webhooks/payments', [WebhookController::class, 'payments'])->name('api.webhooks.payments');

    Route::middleware(['api.token', 'throttle:api'])->group(function (): void {
        Route::get('/me', [ApiController::class, 'me'])->name('api.me');
        Route::get('/properties', [ApiController::class, 'properties'])->name('api.properties');
        Route::get('/competencies', [ApiController::class, 'competencies'])->name('api.competencies');
        Route::post('/competencies/{competency}/payments', [ApiController::class, 'storePayment'])->name('api.competencies.payments');
    });
});
