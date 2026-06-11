<?php

declare(strict_types=1);

namespace App\Domain\Notification;

use App\Domain\Notification\Exceptions\InvalidStateTransition;

/**
 * Доменный сервис - допустимые переходы статуса уведомления.
 *
 *   queued → sent → delivered  - успешное прохождение
 *   queued → queued            - повтор (retry, attempts++)
 *   queued | sent → failed     - отказ
 */
final class StateMachine
{
    /**
     * Список разрешённых целевых статусов для каждого исходного.
     *
     * @return list<NotificationStatus>
     */
    public function allowedFrom(NotificationStatus $from): array
    {
        return match ($from) {
            NotificationStatus::Queued => [
                NotificationStatus::Sent,
                NotificationStatus::Failed,
                NotificationStatus::Queued,
            ],
            NotificationStatus::Sent => [
                NotificationStatus::Delivered,
                NotificationStatus::Failed,
            ],
            NotificationStatus::Delivered, NotificationStatus::Failed => [],
        };
    }

    public function canTransition(NotificationStatus $from, NotificationStatus $to): bool
    {
        return in_array($to, $this->allowedFrom($from), strict: true);
    }

    /**
     * @throws InvalidStateTransition если переход недопустим
     */
    public function assertCanTransition(NotificationStatus $from, NotificationStatus $to): void
    {
        if (! $this->canTransition($from, $to)) {
            throw InvalidStateTransition::between($from, $to);
        }
    }
}
