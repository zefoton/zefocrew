<?php

use App\Http\Controllers\Api\MetricsController;
use App\Http\Controllers\Api\TelegramWebhookController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [MetricsController::class, 'health']);

Route::middleware('throttle:60,1')->group(function () {
    Route::post('/webhook/whatsapp', WhatsAppWebhookController::class);
    Route::post('/webhook/telegram', TelegramWebhookController::class);
    Route::post('/metrics/report', [MetricsController::class, 'report']);
});
