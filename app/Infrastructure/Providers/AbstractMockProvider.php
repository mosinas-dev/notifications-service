<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\Provider\Exceptions\ProviderException;
use App\Domain\Provider\Provider;
use App\Models\Notification;

/**
 * Базовый mock внешнего провайдера, имитирует:
 *  - сетевую задержку
 *  - сбои
 *  возвращает синтетический external_id
 */
abstract class AbstractMockProvider implements Provider
{
    public function __construct(
        private readonly MockProviderSettings $settings,
    ) {}

    /**
     * @param \App\Models\Notification $notification
     *
     * @return string
     * @throws \Random\RandomException
     */
    public function send(Notification $notification): string
    {
        $this->simulateLatency();

        if ($this->settings->shouldFail()) {
            throw new ProviderException(sprintf('%s provider transient failure (mocked).', $this->prefix()));
        }

        return sprintf('%s_%s', $this->prefix(), bin2hex(random_bytes(8)));
    }

    abstract protected function prefix(): string;

    /**
     * @throws \Random\RandomException
     */
    private function simulateLatency(): void
    {
        $min = max(0, $this->settings->minDelayMs);
        $max = max($min, $this->settings->maxDelayMs);

        usleep(random_int($min, $max) * 1000);
    }
}
