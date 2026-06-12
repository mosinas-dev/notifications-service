<?php

use App\Domain\Idempotency\Exceptions\IdempotencyConflict;
use App\Domain\Idempotency\Exceptions\IdempotencyInProgress;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // тот же ключ + другой payload = 409
        $exceptions->render(fn (IdempotencyConflict $e) => new JsonResponse([
            'message' => $e->getMessage(),
            'code' => 'idempotency_conflict',
        ], 409));

        // параллельный запрос ещё обрабатывается = 409
        $exceptions->render(fn (IdempotencyInProgress $e) => new JsonResponse([
            'message' => $e->getMessage(),
            'code' => 'idempotency_in_progress',
        ], 409));
    })->create();
