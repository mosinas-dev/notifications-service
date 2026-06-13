<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Outbox\OutboxRepository;
use App\Models\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentOutboxRepository implements OutboxRepository
{
    private const int INSERT_CHUNK = 1000;

    private const int LEASE_SECONDS = 60;

    public function insertBatch(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $now = now();
        $rows = array_map(static function (array $row) use ($now): array {
            $row['uuid'] ??= (string) Str::uuid7();
            $row['created_at'] ??= $now;
            if (isset($row['payload']) && is_array($row['payload'])) {
                $row['payload'] = json_encode($row['payload'], JSON_THROW_ON_ERROR);
            }

            return $row;
        }, $rows);

        foreach (array_chunk($rows, self::INSERT_CHUNK) as $chunk) {
            Outbox::query()->insert($chunk);
        }
    }

    public function claimUnpublished(int $limit): array
    {
        return DB::transaction(function () use ($limit): array {
            $entries = Outbox::query()
                ->whereNull('published_at')
                ->where(function ($query): void {
                    $query->whereNull('claimed_at')
                        ->orWhere('claimed_at', '<', now()->subSeconds(self::LEASE_SECONDS));
                })
                ->orderBy('uuid')
                ->limit($limit)
                ->lock('for update skip locked')
                ->get();

            if ($entries->isEmpty()) {
                return [];
            }

            Outbox::query()
                ->whereIn('uuid', $entries->pluck('uuid')->all())
                ->update(['claimed_at' => now()]);

            return $entries->all();
        });
    }

    public function markPublished(array $uuids): void
    {
        if ($uuids === []) {
            return;
        }

        Outbox::query()
            ->whereIn('uuid', $uuids)
            ->update(['published_at' => DB::raw('now()')]);
    }
}
