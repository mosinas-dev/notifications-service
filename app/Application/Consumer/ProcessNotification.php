<?php

declare(strict_types=1);

namespace App\Application\Consumer;

use App\Domain\Messaging\MessagePublisher;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Provider\Exceptions\ProviderException;
use App\Domain\Provider\ProviderRegistry;
use App\Domain\Support\TransactionManager;
use App\Models\Notification;

/**
 * Обработка одного сообщения из очереди.
 *
 * Exactly-once на уровне бизнес-логики: всю обработку ведём в транзакции и
 * читаем строку через SELECT … FOR UPDATE.
 *
 * При at-least-once-доставке (дубль publish, два consumer'а с prefetch>1)
 * второй процесс блокируется на локе, а после коммита первого видит статус ≠ queued
 * и тихо выходит — провайдер вызывается ровно один раз.
 *
 *   success          queued→sent (+external_id)
 *   ProviderException, есть попытки -> attempts++, publishRetry, остаёмся queued
 *   ProviderException, попытки кончились -> queued→failed
 */
final readonly class ProcessNotification
{
    public function __construct(
        private NotificationRepository $notifications,
        private ProviderRegistry $providers,
        private MessagePublisher $publisher,
        private TransactionManager $tx,
        private int $maxAttempts,
    ) {}

    public function execute(string $notificationUuid): void
    {
        $retry = $this->tx->run(function () use ($notificationUuid): ?array {
            $notification = $this->notifications->lockForUpdate($notificationUuid);

            if ($notification === null || $notification->status !== NotificationStatus::Queued) {
                // нет строки / уже забрал другой воркер / уже обработано
                return null;
            }

            try {
                $externalId = $this->providers->for($notification->channel)->send($notification);
            } catch (ProviderException $e) {
                return $this->handleFailure($notification, $e);
            }

            $notification->external_id = $externalId;
            $this->notifications->applyTransition($notification, NotificationStatus::Sent, [
                'external_id' => $externalId,
            ]);

            return null;
        });

        if ($retry !== null) {
            // attempts++ и переход в queued уже зафиксированы; если publish упадёт,
            // consumer сделает nack(requeue) и сообщение переобработается (без потери).
            $this->publisher->publishRetry($retry['priority'], $retry['payload'], $retry['attempt']);
        }
    }

    /**
     * @param \App\Models\Notification                          $notification
     * @param \App\Domain\Provider\Exceptions\ProviderException $e
     *
     * @return array{priority: string, payload: array<string, mixed>, attempt: int}|null
     */
    private function handleFailure(Notification $notification, ProviderException $e): ?array
    {
        $attempt = $notification->attempts + 1;
        $notification->attempts = $attempt;
        $notification->last_error = $e->getMessage();

        if ($attempt >= $this->maxAttempts) {
            $this->notifications->applyTransition($notification, NotificationStatus::Failed, [
                'attempt' => $attempt,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $this->notifications->applyTransition($notification, NotificationStatus::Queued, [
            'attempt' => $attempt,
            'error' => $e->getMessage(),
            'retry' => true,
        ]);

        return [
            'priority' => $notification->priority->value,
            'payload' => [
                'notification_uuid' => $notification->uuid,
                'channel' => $notification->channel->value,
                'priority' => $notification->priority->value,
            ],
            'attempt' => $attempt,
        ];
    }
}
