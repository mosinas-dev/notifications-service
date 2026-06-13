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
     * @param string $uuid
     *
     * @return \App\Models\Notification|null
     */
    public function lockForUpdate(string $uuid): ?Notification;

    /**
     * @param string $externalId
     *
     * @return \App\Models\Notification|null
     */
    public function findByExternalId(string $externalId): ?Notification;

    /**
     * @param string $externalId
     *
     * @return \App\Models\Notification|null
     */
    public function lockForUpdateByExternalId(string $externalId): ?Notification;

    /**
     * @param string                                           $recipientUuid
     * @param \App\Domain\Notification\NotificationStatus|null $status
     * @param int                                              $limit
     * @param string|null                                      $beforeUuid
     *
     * @return list<Notification>
     */
    public function recipientNotifications(string $recipientUuid, ?NotificationStatus $status, int $limit, ?string $beforeUuid): array;

    /**
     * @param \App\Models\Notification                    $notification
     * @param \App\Domain\Notification\NotificationStatus $to
     * @param  array<string, mixed>                       $metadata
     *
     * @return void
     */
    public function applyTransition(Notification $notification, NotificationStatus $to, array $metadata = []): void;
}
