<?php

declare(strict_types=1);

return [
    /**
     * Ingress — лимит запросов к API на инициатора (по IP), запросов в минуту.
     * Применяется middleware `throttle:bulk` на эндпоинте /bulk.
     */
    'ingress' => [
        'max' => (int) env('RATELIMIT_INGRESS_PER_MINUTE', 60),
    ],

    /**
     * Per-recipient — сколько уведомлений можно принять одному получателю за окно
     * (анти-спам). Проверяется в SendBulkNotificationAction.
     */
    'recipient' => [
        'max' => (int) env('RATELIMIT_RECIPIENT_MAX', 5),
        'window' => (int) env('RATELIMIT_RECIPIENT_WINDOW', 3600),
    ],
];