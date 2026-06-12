<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BulkNotificationController;
use App\Http\Controllers\Api\V1\ProviderWebhookController;
use App\Http\Controllers\Api\V1\RecipientHistoryController;
use App\Http\Middleware\IdempotencyKeyRequired;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/notifications/bulk', BulkNotificationController::class)
        ->middleware(IdempotencyKeyRequired::class);

    Route::post('/providers/webhook', ProviderWebhookController::class);

    Route::get('/recipients/{recipientUuid}/notifications', RecipientHistoryController::class)
        ->whereUuid('recipientUuid');
});