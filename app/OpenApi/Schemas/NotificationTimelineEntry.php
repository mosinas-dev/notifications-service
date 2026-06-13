<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'NotificationTimelineEntry')]
final class NotificationTimelineEntry
{
    #[OA\Property(type: 'string', example: 'queued', nullable: true, enum: ['queued', 'sent', 'delivered', 'failed'])]
    public ?string $from;

    #[OA\Property(type: 'string', example: 'sent', enum: ['queued', 'sent', 'delivered', 'failed'])]
    public string $to;

    #[OA\Property(type: 'object', nullable: true, additionalProperties: true)]
    public ?array $metadata;

    #[OA\Property(type: 'string', format: 'date-time', nullable: true)]
    public ?string $occurred_at;
}
