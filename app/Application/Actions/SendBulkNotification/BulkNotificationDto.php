<?php

declare(strict_types=1);

namespace App\Application\Actions\SendBulkNotification;

use App\Domain\Notification\Channel;
use App\Domain\Notification\Priority;

/**
 * Входной DTO массовой рассылки
 */
final class BulkNotificationDto
{
    /**
     * @param string                            $idempotencyKey
     * @param \App\Domain\Notification\Channel  $channel
     * @param \App\Domain\Notification\Priority $priority
     * @param string                            $message
     * @param array                             $recipientUuids
     */
    public function __construct(
        public readonly string $idempotencyKey,
        public readonly Channel $channel,
        public readonly Priority $priority,
        public readonly string $message,
        public readonly array $recipientUuids,
    ) {}

    /**
     * Детерминированный хэш payload для сверки идемпотентности
     *
     * @return string
     */
    public function payloadHash(): string
    {
        $recipients = $this->recipientUuids;
        sort($recipients);

        return hash('sha256', implode('|', [
            $this->channel->value,
            $this->priority->value,
            $this->message,
            implode(',', $recipients),
        ]));
    }
}
