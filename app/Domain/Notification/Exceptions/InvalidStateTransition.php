<?php

declare(strict_types=1);

namespace App\Domain\Notification\Exceptions;

use App\Domain\Notification\NotificationStatus;
use DomainException;

/**
 * Попытка недопустимого перехода статуса уведомления.
 */
final class InvalidStateTransition extends DomainException
{
    public static function between(NotificationStatus $from, NotificationStatus $to): self
    {
        return new self(
            sprintf('Cannot transition notification from "%s" to "%s".', $from->value, $to->value),
        );
    }
}