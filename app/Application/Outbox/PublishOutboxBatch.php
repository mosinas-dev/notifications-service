<?php

declare(strict_types=1);

namespace App\Application\Outbox;

use App\Domain\Messaging\MessagePublisher;
use App\Domain\Outbox\OutboxRepository;

/**
 * Одна итерация outbox-relay.
 *
 *   1. claim — забрать неопубликованные записи (FOR UPDATE SKIP LOCKED +
 *      пометка claimed_at) в КОРОТКОЙ транзакции внутри репозитория;
 *   2. publish — опубликовать каждую в брокер ВНЕ транзакции, не держа лок
 *      строки на время сетевого round-trip;
 *   3. markPublished — проставить published_at опубликованным.
 *
 * At-least-once: если publish упадёт посреди батча, в markPublished попадут
 * только реально отправленные; остальные останутся published_at IS NULL и будут
 * перезабраны следующей итерацией по истечении lease. Дубль на стороне брокера
 * безопасен — consumer идемпотентен (claim строки под FOR UPDATE).
 */
final readonly class PublishOutboxBatch
{
    public function __construct(
        private OutboxRepository $outbox,
        private MessagePublisher $publisher,
    ) {}

    /**
     * @param int $batchSize
     *
     * @return int
     */
    public function execute(int $batchSize): int
    {
        $entries = $this->outbox->claimUnpublished($batchSize);

        if ($entries === []) {
            return 0;
        }

        $publishedUuids = [];

        try {
            foreach ($entries as $entry) {
                $this->publisher->publish($entry->routing_key, $entry->payload);
                $publishedUuids[] = $entry->uuid;
            }
        } finally {
            // помечаем всё, что успели опубликовать, даже если дальше бросило —
            // непомеченные перезаберёт следующая итерация по истечении lease
            $this->outbox->markPublished($publishedUuids);
        }

        return count($publishedUuids);
    }
}
