<?php

declare(strict_types=1);

use App\Infrastructure\Providers\MockEmailProvider;
use App\Infrastructure\Providers\MockSmsProvider;

return [

    /**
     * Привязка канала к реализации провайдера
     * Ключ = значение Channel. ProviderFactory резолвит класс по каналу.
     * На время задания провайдеры замоканы (внешние SMS/Email не дёргаем).
 */
    'channels' => [
        'sms' => MockSmsProvider::class,
        'email' => MockEmailProvider::class,
    ],

    /**
     * Поведение mock-провайдеров
     *
     * failure_rate — вероятность ошибки [0..1]:
     *
     * 0    — зелёные тесты,
     * 1    — тесты retry-логики,
     * 0.1  — реалистичное демо.
     * delay_ms — имитация сетевой задержки провайдера
     */

    'mock' => [
        'failure_rate' => (float) env('PROVIDER_FAILURE_RATE', 0.1),
        'min_delay_ms' => (int) env('PROVIDER_MIN_DELAY_MS', 50),
        'max_delay_ms' => (int) env('PROVIDER_MAX_DELAY_MS', 200),
    ],
];
