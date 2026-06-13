<?php

declare(strict_types=1);

namespace App\Domain\RateLimiting;

interface RateLimiter
{
    public function allow(string $key, int $maxPerWindow, int $windowSeconds): bool;
}
