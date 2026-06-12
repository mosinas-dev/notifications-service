<?php

declare(strict_types=1);

namespace App\Application\Outbox;

use App\Domain\Messaging\MessagePublisher;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\Support\TransactionManager;

/**
 * Одна итерация outbox-relay: под транзакцией забрать неопубликованные записи
 * (FOR UPDATE SKIP LOCKED), опубликовать каждую в брокер, пометить published.
 *
 * At-least-once: если publish бросит посреди батча — транзакция откатится,
 * markPublished не выполнится, записи переотправятся в следующей итерации.
 * Дубль на стороне брокера безопасен — consumer идемпотентен.
 */
final readonly class PublishOutboxBatch
{
    public function __construct(
        private TransactionManager $tx,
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
        return $this->tx->run(function () use ($batchSize): int {
            $entries = $this->outbox->lockUnpublished($batchSize);

            if ($entries === []) {
                return 0;
            }

            $publishedUuids = [];
            foreach ($entries as $entry) {
                $this->publisher->publish($entry->routing_key, $entry->payload);
                $publishedUuids[] = $entry->uuid;
            }

            $this->outbox->markPublished($publishedUuids);

            return count($publishedUuids);
        });
    }
}
