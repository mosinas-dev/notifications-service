<?php

declare(strict_types=1);

namespace App\Domain\Idempotency\Exceptions;

use RuntimeException;

/**
 * Параллельный запрос с тем же Idempotency-Key ещё обрабатывается (кэш ответа не успел заполниться)
 */
final class IdempotencyInProgress extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self(sprintf(
            'A request with Idempotency-Key "%s" is still being processed. Retry shortly.',
            $key,
        ));
    }
}
