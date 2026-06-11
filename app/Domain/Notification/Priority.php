<?php

declare(strict_types=1);

namespace App\Domain\Notification;

/**
 * Приоритет рассылки.
 */
enum Priority: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';
}
