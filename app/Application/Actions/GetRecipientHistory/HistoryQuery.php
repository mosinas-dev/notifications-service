<?php

declare(strict_types=1);

namespace App\Application\Actions\GetRecipientHistory;

use App\Domain\Notification\NotificationStatus;

/**
 * Входной DTO истории получателя. Keyset-пагинация по uuid (v7 ⇒ по времени).
 */
final class HistoryQuery
{
    public function __construct(
        public readonly string $recipientUuid,
        public readonly ?NotificationStatus $status,
        public readonly int $limit,
        public readonly ?string $cursor,
    ) {}
}