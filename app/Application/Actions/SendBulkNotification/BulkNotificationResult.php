<?php

declare(strict_types=1);

namespace App\Application\Actions\SendBulkNotification;

/**
 * Выходной DTO массовой рассылки.
 */
final readonly class BulkNotificationResult
{
    /**
     * @param string $batchId
     * @param int    $acceptedCount
     */
    public function __construct(
        public string $batchId,
        public int $acceptedCount,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self((string) $data['batch_id'], (int) $data['accepted_count']);
    }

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
