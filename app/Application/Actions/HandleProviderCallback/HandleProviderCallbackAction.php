<?php

declare(strict_types=1);

namespace App\Application\Actions\HandleProviderCallback;

use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Support\TransactionManager;

/**
 * Обработка вебхука провайдера
 *
 * Идемпотентно и устойчиво к гонке:
 *   - не нашли по external_id (вебхук пришёл раньше, чем consumer записал sent) → no-op;
 *   - статус уже не sent (delivered/failed/queued) → no-op;
 *   - неизвестный статус провайдера → no-op.
 */
final readonly class HandleProviderCallbackAction
{
    public function __construct(
        private NotificationRepository $notifications,
        private TransactionManager $tx,
    ) {}

    public function execute(ProviderCallbackDto $dto): void
    {
        $this->tx->run(function () use ($dto): void {
            $notification = $this->notifications->lockForUpdateByExternalId($dto->externalId);

            if ($notification === null || $notification->status !== NotificationStatus::Sent) {
                return;
            }

            $target = $this->mapStatus($dto->status);

            if ($target === null) {
                return;
            }

            $this->notifications->applyTransition($notification, $target, [
                'source' => 'webhook',
                'provider_status' => $dto->status,
                'occurred_at' => $dto->occurredAt,
            ]);
        });
    }

    private function mapStatus(string $providerStatus): ?NotificationStatus
    {
        return match (strtolower($providerStatus)) {
            'delivered' => NotificationStatus::Delivered,
            'failed', 'rejected', 'undelivered' => NotificationStatus::Failed,
            default => null,
        };
    }
}
