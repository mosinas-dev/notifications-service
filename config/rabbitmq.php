<?php

declare(strict_types=1);

return [
    'connection' => [
        'host' => env('RABBITMQ_HOST', 'rabbitmq'),
        'port' => (int) env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'vhost' => env('RABBITMQ_VHOST', '/'),
        'heartbeat' => (int) env('RABBITMQ_HEARTBEAT', 30),
        'connection_timeout' => (float) env('RABBITMQ_CONNECTION_TIMEOUT', 3.0),
        'read_write_timeout' => (float) env('RABBITMQ_READ_WRITE_TIMEOUT', 130.0),
    ],

    /**
     * Exchanges
     *
     * work  — основной direct-exchange, routing key = значение Priority
     * retry — direct-exchange для отложенных повторов (TTL + DLX)
     * dead  — на случай, если consumer нe смог корректно обработать и перевести в failed
     */
    'exchanges' => [
        'work' => env('RABBITMQ_WORK_EXCHANGE', 'notifications'),
        'retry' => env('RABBITMQ_RETRY_EXCHANGE', 'notifications.retry'),
        'dead' => env('RABBITMQ_DEAD_EXCHANGE', 'notifications.dead'),
    ],

    /**
     * Workers
     * Ключ массива = значение Priority (оно же routing key в work exchange)
     * Раздельные очереди + раздельные пулы consumer'ов гарантируют SLA транзакционные никогда не ждут за маркетингом.
     */
    'queues' => [
        'transactional' => env('RABBITMQ_QUEUE_TRANSACTIONAL', 'notifications.transactional'),
        'marketing' => env('RABBITMQ_QUEUE_MARKETING', 'notifications.marketing'),
        'dead' => env('RABBITMQ_QUEUE_DEAD', 'notifications.dead'),
    ],

    /**
     * Retry / exponential backoff
     * На каждый уровень backoff и на каждый приоритет создаётся отдельная retry-очередь с собственным x-message-ttl —
     * это исключаетhead-of-line blocking, который возникает при per-message TTL в общей очереди.
     *
     * Имя очереди: {retry exchange}.{priority}.{level}
     */
    'backoff_ms' => array_values(array_filter(array_map(
        static fn (string $value): int => (int) trim($value),
        explode(',', (string) env('RABBITMQ_BACKOFF_MS', '1000,5000,30000,300000,1800000')),
    ))),

    'max_attempts' => (int) env('RABBITMQ_MAX_ATTEMPTS', 6),

    'publish_confirm_timeout' => (float) env('RABBITMQ_PUBLISH_CONFIRM_TIMEOUT', 5.0),

    /**
     * Consumer
     * prefetch (QoS) ограничивает число неподтверждённых сообщений на канал
     */
    'prefetch_transactional' => (int) env('RABBITMQ_PREFETCH_TRANSACTIONAL', 5),
    'prefetch_marketing' => (int) env('RABBITMQ_PREFETCH_MARKETING', 50),
];
