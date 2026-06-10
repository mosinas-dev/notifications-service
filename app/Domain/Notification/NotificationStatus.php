<?php

declare(strict_types=1);

namespace App\Domain\Notification;

/**
 * Статус уведомления.
 *
 * queued → sent → delivered — успешно.
 * queued/sent → failed — терминальный отказ.
 */
enum NotificationStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';

    /**
     * Терминальный статус — дальнейшие переходы запрещены.
     */
    public function isTerminal(): bool
    {
        return match ($this) {
            self::Delivered, self::Failed => true,
            self::Queued, self::Sent => false,
        };
    }
}
