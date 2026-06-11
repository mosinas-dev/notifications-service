<?php

declare(strict_types=1);

namespace App\Domain\Idempotency;

/**
 * Результат резервирования Idempotency-Key.
 */
enum IdempotencyState
{
    case Fresh;      // ключ виден впервые — обрабатываем запрос
    case Duplicate;  // тот же ключ + тот же payload — вернуть кэшированный результат
    case Conflict;   // тот же ключ + другой payload — 409
}