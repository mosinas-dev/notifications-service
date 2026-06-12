<?php

declare(strict_types=1);

namespace App\Application\Actions\GetRecipientHistory;

use App\Domain\Notification\NotificationRepository;

final readonly class GetRecipientHistoryAction
{
    public function __construct(
        private NotificationRepository $notifications,
    ) {}

    public function execute(HistoryQuery $query): HistoryResult
    {
        $rows = $this->notifications->recipientNotifications(
            $query->recipientUuid,
            $query->status,
            $query->limit + 1,
            $query->cursor,
        );

        $hasMore = count($rows) > $query->limit;
        $items = $hasMore ? array_slice($rows, 0, $query->limit) : $rows;
        $nextCursor = $hasMore && $items !== [] ? end($items)->uuid : null;

        return new HistoryResult($items, $nextCursor);
    }
}
