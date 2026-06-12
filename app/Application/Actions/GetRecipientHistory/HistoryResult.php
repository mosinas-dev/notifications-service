<?php

declare(strict_types=1);

namespace App\Application\Actions\GetRecipientHistory;

use App\Models\Notification;

/**
 * Выходной DTO истории: страница уведомлений + курсор на следующую.
 */
final class HistoryResult
{
    /**
     * @param  list<Notification>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly ?string $nextCursor,
    ) {}
}