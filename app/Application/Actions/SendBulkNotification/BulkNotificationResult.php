<?php

declare(strict_types=1);

namespace App\Application\Actions\SendBulkNotification;

/**
 * Выходной DTO массовой рассылки.
 */
final class BulkNotificationResult
{
    /**
     * @param string $batchId
     * @param int    $acceptedCount
     */
    public function __construct(
        public readonly string $batchId,
        public readonly int $acceptedCount,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'batch_id' => $this->batchId,
            'accepted_count' => $this->acceptedCount,
        ];
    }
}
