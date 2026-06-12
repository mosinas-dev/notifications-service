<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

/**
 * Schema-only класс для OpenAPI
 */
#[OA\Schema(
    schema: 'BulkNotificationRequest',
    required: ['channel', 'priority', 'message', 'recipient_ids'],
)]
final class BulkNotificationRequest
{
    #[OA\Property(type: 'string', example: 'sms', enum: ['sms', 'email'])]
    public string $channel;

    #[OA\Property(type: 'string', example: 'transactional', enum: ['transactional', 'marketing'])]
    public string $priority;

    #[OA\Property(type: 'string', example: 'Ваш код: 1234', maxLength: 1000)]
    public string $message;

    /** @var list<string> */
    #[OA\Property(
        type: 'array',
        items: new OA\Items(type: 'string', format: 'uuid'),
        example: ['550e8400-e29b-41d4-a716-446655440000'],
        maxItems: 10000,
    )]
    public array $recipient_ids;
}
