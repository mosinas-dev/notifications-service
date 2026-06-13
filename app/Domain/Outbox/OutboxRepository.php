<?php

declare(strict_types=1);

namespace App\Domain\Outbox;

use App\Models\Outbox;

interface OutboxRepository
{
    /**
     * @param  list<array<string, mixed>>  $rows
     *
     * @return void
     */
    public function insertBatch(array $rows): void;

    /**
     * @param int $limit
     *
     * @return list<Outbox>
     */
    public function claimUnpublished(int $limit): array;

    /**
     * @param  list<string> $uuids
     *
     * @return void
     */
    public function markPublished(array $uuids): void;
}
