<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Response;

/**
 * Проверка наличия заголовока Idempotency-Key (формат UUID)
 */
final class IdempotencyKeyRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || ! Uuid::isValid($key)) {
            return new JsonResponse([
                'message' => 'A valid Idempotency-Key header (UUID) is required.',
                'code' => 'idempotency_key_required',
            ], 400);
        }

        return $next($request);
    }
}
