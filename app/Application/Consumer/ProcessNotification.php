<?php

declare(strict_types=1);

namespace App\Application\Consumer;

use App\Domain\Messaging\MessagePublisher;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Provider\Exceptions\ProviderException;
use App\Domain\Provider\ProviderRegistry;
use App\Models\Notification;

/**
 * Обработка одного сообщения из очереди.
 *
 * Идемпотентность: если уведомления нет или оно уже не queued (дубль publish / уже обработано) — тихо пропускаем.
 *  Иначе шлём через провайдера:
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
        private int $maxAttempts,
    ) {}

    public function execute(string $notificationUuid): void
    {
        $notification = $this->notifications->findByUuid($notificationUuid);

        if ($notification === null || $notification->status !== NotificationStatus::Queued) {
            return;
        }

        try {
            $externalId = $this->providers->for($notification->channel)->send($notification);
        } catch (ProviderException $e) {
            $this->handleFailure($notification, $e);

            return;
        }

        $notification->external_id = $externalId;
        $this->notifications->applyTransition($notification, NotificationStatus::Sent, [
            'external_id' => $externalId,
        ]);
    }

    private function handleFailure(Notification $notification, ProviderException $e): void
    {
        $attempt = $notification->attempts + 1;
        $notification->attempts = $attempt;
        $notification->last_error = $e->getMessage();

        if ($attempt >= $this->maxAttempts) {
            $this->notifications->applyTransition($notification, NotificationStatus::Failed, [
                'attempt' => $attempt,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        $this->notifications->applyTransition($notification, NotificationStatus::Queued, [
            'attempt' => $attempt,
            'error' => $e->getMessage(),
            'retry' => true,
        ]);

        $this->publisher->publishRetry(
            $notification->priority->value,
            [
                'notification_uuid' => $notification->uuid,
                'channel' => $notification->channel->value,
                'priority' => $notification->priority->value,
            ],
            $attempt,
        );
    }
}
