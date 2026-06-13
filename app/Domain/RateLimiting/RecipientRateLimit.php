<?php

declare(strict_types=1);

namespace App\Domain\RateLimiting;

/**
 * Политика анти-спама: сколько уведомлений можно принять одному получателю за окно.
 * Значения берутся из конфига в service-провайдере (config() вне домена).
 */
final readonly class RecipientRateLimit
{
    public function __construct(
        public int $maxPerWindow,
        public int $windowSeconds,
    ) {}
}