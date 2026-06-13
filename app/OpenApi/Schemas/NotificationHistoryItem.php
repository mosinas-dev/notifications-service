<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'NotificationHistoryItem')]
final class NotificationHistoryItem
{
    #[OA\Property(type: 'string', format: 'uuid')]
    public string $uuid;

    #[OA\Property(type: 'string', format: 'uuid')]
    public string $recipient_uuid;

    #[OA\Property(type: 'string', enum: ['sms', 'email'])]
    public string $channel;

    #[OA\Property(type: 'string', enum: ['transactional', 'marketing'])]
    public string $priority;

    #[OA\Property(type: 'string', enum: ['queued', 'sent', 'delivered', 'failed'])]
    public string $status;

    #[OA\Property(type: 'string', example: 'sms_a1b2c3d4', nullable: true)]
    public ?string $external_id;

    #[OA\Property(type: 'integer', example: 0, minimum: 0)]
    public int $attempts;

    #[OA\Property(type: 'string', format: 'date-time', nullable: true)]
    public ?string $created_at;

    /** @var list<NotificationTimelineEntry> */
    #[OA\Property(type: 'array', items: new OA\Items(ref: '#/components/schemas/NotificationTimelineEntry'))]
    public array $timeline;
}
