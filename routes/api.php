<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BulkNotificationController;
use App\Http\Middleware\IdempotencyKeyRequired;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/notifications/bulk', BulkNotificationController::class)
        ->middleware(IdempotencyKeyRequired::class);
});
