<?php

declare(strict_types=1);

namespace App\Domain\Notification;

use App\Models\Notification;

interface NotificationRepository
{
    /**
     * @param  list<array<string, mixed>>  $rows
     *
     * @return list<string>
     */
    public function insertIgnoringDuplicates(array $rows): array;

    /**
     * @param string $uuid
     *
     * @return \App\Models\Notification|null
     */
    public function findByUuid(string $uuid): ?Notification;

    /**
     * @param string $externalId
     *
     * @return \App\Models\Notification|null
     */
    public function findByExternalId(string $externalId): ?Notification;

    /**
     * @param \App\Models\Notification                    $notification
     * @param \App\Domain\Notification\NotificationStatus $to
     * @param  array<string, mixed>                       $metadata
     *
     * @return void
     */
    public function applyTransition(Notification $notification, NotificationStatus $to, array $metadata = []): void;
}
