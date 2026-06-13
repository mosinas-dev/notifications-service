<?php

declare(strict_types=1);

namespace App\Application\Actions\SendBulkNotification;

use App\Domain\Idempotency\Exceptions\IdempotencyConflict;
use App\Domain\Idempotency\Exceptions\IdempotencyInProgress;
use App\Domain\Idempotency\IdempotencyState;
use App\Domain\Idempotency\IdempotencyStore;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\RateLimiting\RateLimiter;
use App\Domain\RateLimiting\RecipientRateLimit;
use App\Domain\Support\TransactionManager;
use Ramsey\Uuid\Uuid;

final class SendBulkNotificationAction
{
    private const int DUPLICATE_READ_RETRIES = 2;

    private const int DUPLICATE_READ_DELAY_US = 50_000;

    public function __construct(
        private readonly IdempotencyStore $idempotency,
        private readonly NotificationRepository $notifications,
        private readonly OutboxRepository $outbox,
        private readonly TransactionManager $tx,
        private readonly RateLimiter $rateLimiter,
        private readonly RecipientRateLimit $recipientLimit,
    ) {}

    /**
     * @throws IdempotencyConflict
     * @throws IdempotencyInProgress
     */
    public function execute(BulkNotificationDto $dto): BulkNotificationResult
    {
        $state = $this->idempotency->reserve($dto->idempotencyKey, $dto->payloadHash());

        return match ($state) {
            IdempotencyState::Conflict => throw IdempotencyConflict::forKey($dto->idempotencyKey),
            IdempotencyState::Duplicate => $this->resolveDuplicate($dto->idempotencyKey),
            IdempotencyState::Fresh => $this->process($dto),
        };
    }

    private function process(BulkNotificationDto $dto): BulkNotificationResult
    {
        $batchUuid = (string) Uuid::uuid7();

        $recipients = array_values(array_unique($dto->recipientUuids));

        // per-recipient лимит (анти-спам): отсеиваем получателей, превысивших лимит за окно.
        // Отклонённые просто не попадают в accepted_count (детали — README «Дальнейшие шаги»).
        $allowed = array_values(array_filter(
            $recipients,
            fn (string $recipientUuid): bool => $this->rateLimiter->allow(
                sprintf('ratelimit:recipient:%s:%s', $recipientUuid, $dto->channel->value),
                $this->recipientLimit->maxPerWindow,
                $this->recipientLimit->windowSeconds,
            ),
        ));

        try {
            $result = $this->tx->run(function () use ($dto, $batchUuid, $allowed): BulkNotificationResult {
                $rows = array_map(static fn (string $recipientUuid): array => [
                    'uuid' => (string) Uuid::uuid7(),
                    'batch_uuid' => $batchUuid,
                    'idempotency_key' => $dto->idempotencyKey,
                    'recipient_uuid' => $recipientUuid,
                    'channel' => $dto->channel->value,
                    'priority' => $dto->priority->value,
                    'message' => $dto->message,
                    'status' => NotificationStatus::Queued->value,
                ], $allowed);

                $insertedUuids = $this->notifications->insertIgnoringDuplicates($rows);

                $routingKey = $dto->priority->value;
                $outboxRows = array_map(static fn (string $uuid): array => [
                    'aggregate_uuid' => $uuid,
                    'payload' => [
                        'notification_uuid' => $uuid,
                        'channel' => $dto->channel->value,
                        'priority' => $dto->priority->value,
                    ],
                    'routing_key' => $routingKey,
                ], $insertedUuids);

                $this->outbox->insertBatch($outboxRows);

                return new BulkNotificationResult($batchUuid, count($insertedUuids));
            });

            $this->idempotency->remember($dto->idempotencyKey, $result->toArray());
        } catch (\Throwable $e) {
            // запись не доведена до конца — снимаем резерв, иначе повторы 24ч ловят 409
            $this->idempotency->release($dto->idempotencyKey);

            throw $e;
        }

        return $result;
    }

    /**
     * Duplicate: пытаемся отдать закэшированный ответ
     */
    private function resolveDuplicate(string $key): BulkNotificationResult
    {
        $cached = $this->idempotency->get($key);

        for ($i = 0; $cached === null && $i < self::DUPLICATE_READ_RETRIES; $i++) {
            usleep(self::DUPLICATE_READ_DELAY_US);
            $cached = $this->idempotency->get($key);
        }

        if ($cached !== null) {
            return BulkNotificationResult::fromArray($cached);
        }

        throw IdempotencyInProgress::forKey($key);
    }
}