<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'RecipientHistoryResponse')]
final class RecipientHistoryResponse
{
    /** @var list<NotificationHistoryItem> */
    #[OA\Property(type: 'array', items: new OA\Items(ref: '#/components/schemas/NotificationHistoryItem'))]
    public array $items;

    #[OA\Property(description: 'Курсор следующей страницы (null — конец)', type: 'string', format: 'uuid', nullable: true)]
    public ?string $next_cursor;
}
