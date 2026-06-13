<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BulkNotificationController;
use App\Http\Controllers\Api\V1\ProviderWebhookController;
use App\Http\Controllers\Api\V1\RecipientHistoryController;
use App\Http\Middleware\IdempotencyKeyRequired;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/notifications/bulk', BulkNotificationController::class)
        ->middleware(["throttle:bulk", IdempotencyKeyRequired::class]);

    Route::post('/providers/webhook', ProviderWebhookController::class);

    Route::get('/recipients/{recipientUuid}/notifications', RecipientHistoryController::class)
        ->whereUuid('recipientUuid');
});

Route::get('/postman', function (): Response {
    $path = base_path('postman/notification-service.postman_collection.json');

    abort_unless(is_file($path), 404);

    return new Response(
        (string) file_get_contents($path),
        200,
        ['Content-Type' => 'application/json'],
    );
})->name('api.postman');
