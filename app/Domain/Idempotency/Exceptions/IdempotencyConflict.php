<?php

declare(strict_types=1);

namespace App\Domain\Idempotency\Exceptions;

use RuntimeException;

/**
 * Idempotency-Key использован с другим payload - 409 Conflict.
 */
final class IdempotencyConflict extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self(sprintf('Idempotency-Key "%s" was already used with a different payload.', $key));
    }
}
