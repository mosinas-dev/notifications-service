<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Outbox\OutboxRepository;
use App\Models\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentOutboxRepository implements OutboxRepository
{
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

        Outbox::query()->insert($rows);
    }

    public function lockUnpublished(int $limit): array
    {
        return Outbox::query()
            ->whereNull('published_at')
            ->orderBy('uuid')
            ->limit($limit)
            ->lock('for update skip locked')
            ->get()
            ->all();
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
