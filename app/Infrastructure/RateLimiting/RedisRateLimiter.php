<?php

declare(strict_types=1);

namespace App\Infrastructure\RateLimiting;

use App\Domain\RateLimiting\RateLimiter;
use Illuminate\Support\Facades\Redis;

/**
 * Fixed-window лимитер на Redis: счётчик `key` с TTL на окно.
 *
 * Минимальная реализация для демонстрации подхода. Точный sliding-window / token bucket и атомарность INCR+EXPIRE
 * через Lua — см. README «Дальнейшие шаги».
 */
final class RedisRateLimiter implements RateLimiter
{
    public function allow(string $key, int $maxPerWindow, int $windowSeconds): bool
    {
        $current = (int) Redis::incr($key);

        if ($current === 1) {
            // первая попытка в окне — выставляем TTL, по истечении счётчик сбрасывается
            Redis::expire($key, $windowSeconds);
        }

        return $current <= $maxPerWindow;
    }
}
