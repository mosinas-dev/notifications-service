<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

/**
 * Поведение mock-провайдеров. Собирается из config в DeliveryServiceProvider.
 */
final readonly class MockProviderSettings
{
    public function __construct(
        public float $failureRate,
        public int $minDelayMs,
        public int $maxDelayMs,
    ) {}

    public function shouldFail(): bool
    {
        if ($this->failureRate <= 0.0) {
            return false;
        }

        if ($this->failureRate >= 1.0) {
            return true;
        }

        return (mt_rand() / mt_getrandmax()) < $this->failureRate;
    }
}