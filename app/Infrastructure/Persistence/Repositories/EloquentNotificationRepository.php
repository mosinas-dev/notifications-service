<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Notification\StateMachine;
use App\Models\AuditLog;
use App\Models\Notification;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

final class EloquentNotificationRepository implements NotificationRepository
{
    private const array INSERT_COLUMNS = [
        'uuid',
        'batch_uuid',
        'idempotency_key',
        'recipient_uuid',
        'channel',
        'priority',
        'message',
        'status',
        'attempts',
        'created_at',
        'updated_at',
    ];

    private const int INSERT_CHUNK = 1000;

    public function __construct(
        private readonly StateMachine $stateMachine,
    ) {}

    /**
     * @param array $rows
     *
     * @return array|string[]
     */
    public function insertIgnoringDuplicates(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $insertedUuids = [];
        foreach (array_chunk($rows, self::INSERT_CHUNK) as $chunk) {
            foreach ($this->insertChunk($chunk) as $uuid) {
                $insertedUuids[] = $uuid;
            }
        }

        return $insertedUuids;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     *
     * @return list<string>
     */
    private function insertChunk(array $rows): array
    {
        $now = now();
        $placeholders = [];
        $bindings = [];

        foreach ($rows as $row) {
            $row += ['attempts' => 0, 'created_at' => $now, 'updated_at' => $now];

            $cells = [];
            foreach (self::INSERT_COLUMNS as $column) {
                $value = $row[$column];
                $cells[] = '?';
                $bindings[] = $value instanceof DateTimeInterface
                    ? $value->format('Y-m-d H:i:sP')
                    : $value;
            }
            $placeholders[] = '('.implode(', ', $cells).')';
        }

        $sql = sprintf(
            'INSERT INTO notifications (%s) VALUES %s '
            .'ON CONFLICT (idempotency_key, recipient_uuid, channel) DO NOTHING RETURNING uuid',
            implode(', ', self::INSERT_COLUMNS),
            implode(', ', $placeholders),
        );

        $inserted = DB::select($sql, $bindings);

        return array_map(static fn (object $r): string => $r->uuid, $inserted);
    }

    /**
     * @param string $uuid
     *
     * @return \App\Models\Notification|null
     */
    public function findByUuid(string $uuid): ?Notification
    {
        return Notification::query()->find($uuid);
    }

    /**
     * @param string $uuid
     *
     * @return \App\Models\Notification|null
     */
    public function lockForUpdate(string $uuid): ?Notification
    {
        return Notification::query()->whereKey($uuid)->lockForUpdate()->first();
    }

    /**
     * @param string $externalId
     *
     * @return \App\Models\Notification|null
     */
    public function findByExternalId(string $externalId): ?Notification
    {
        return Notification::query()->where('external_id', $externalId)->first();
    }

    /**
     * @param string $externalId
     *
     * @return \App\Models\Notification|null
     */
    public function lockForUpdateByExternalId(string $externalId): ?Notification
    {
        return Notification::query()->where('external_id', $externalId)->lockForUpdate()->first();
    }

    public function recipientNotifications(
        string $recipientUuid,
        ?NotificationStatus $status,
        int $limit,
        ?string $beforeUuid,
    ): array {
        return Notification::query()
            ->where('recipient_uuid', $recipientUuid)
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($beforeUuid, fn ($q) => $q->where('uuid', '<', $beforeUuid))
            ->orderByDesc('uuid')
            ->limit($limit)
            ->with('auditLogs')
            ->get()
            ->all();
    }

    /**
     * @param \App\Models\Notification                    $notification
     * @param \App\Domain\Notification\NotificationStatus $to
     * @param array                                       $metadata
     *
     * @return void
     * @throws \Throwable
     */
    public function applyTransition(Notification $notification, NotificationStatus $to, array $metadata = []): void
    {
        $from = $notification->status;
        $this->stateMachine->assertCanTransition($from, $to);

        DB::transaction(function () use ($notification, $from, $to, $metadata): void {
            $notification->status = $to;
            $notification->save();

            AuditLog::query()->create([
                'notification_uuid' => $notification->uuid,
                'from_status' => $from,
                'to_status' => $to,
                'metadata' => $metadata === [] ? null : $metadata,
            ]);
        });
    }
}
