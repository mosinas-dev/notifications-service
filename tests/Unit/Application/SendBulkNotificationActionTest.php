<?php

declare(strict_types=1);

use App\Application\Actions\SendBulkNotification\BulkNotificationDto;
use App\Application\Actions\SendBulkNotification\BulkNotificationResult;
use App\Application\Actions\SendBulkNotification\SendBulkNotificationAction;
use App\Domain\Idempotency\Exceptions\IdempotencyConflict;
use App\Domain\Idempotency\Exceptions\IdempotencyInProgress;
use App\Domain\Idempotency\IdempotencyState;
use App\Domain\Idempotency\IdempotencyStore;
use App\Domain\Notification\Channel;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\Priority;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\RateLimiting\RateLimiter;
use App\Domain\RateLimiting\RecipientRateLimit;
use App\Domain\Support\TransactionManager;

function bulkDto(array $recipients = ['r1', 'r2'], string $key = 'k1'): BulkNotificationDto
{
    return new BulkNotificationDto($key, Channel::Sms, Priority::Transactional, 'hi', $recipients);
}

function passthroughTx(): TransactionManager
{
    $tx = Mockery::mock(TransactionManager::class);
    $tx->shouldReceive('run')->andReturnUsing(fn (callable $work) => $work());

    return $tx;
}

function allowAllLimiter(): RateLimiter
{
    $limiter = Mockery::mock(RateLimiter::class);
    $limiter->shouldReceive('allow')->andReturn(true);

    return $limiter;
}

function recipientLimit(): RecipientRateLimit
{
    return new RecipientRateLimit(maxPerWindow: 5, windowSeconds: 3600);
}

it('inserts notifications and outbox on a fresh request', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->once()->andReturn(IdempotencyState::Fresh);
    $store->shouldReceive('remember')->once();

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('insertIgnoringDuplicates')->once()
        ->andReturnUsing(fn (array $rows) => array_column($rows, 'uuid'));

    $outbox = Mockery::mock(OutboxRepository::class);
    $outbox->shouldReceive('insertBatch')->once()
        ->with(Mockery::on(fn (array $rows): bool => count($rows) === 2));

    $action = new SendBulkNotificationAction($store, $repo, $outbox, passthroughTx(), allowAllLimiter(), recipientLimit());
    $result = $action->execute(bulkDto());

    expect($result)->toBeInstanceOf(BulkNotificationResult::class)
        ->and($result->acceptedCount)->toBe(2);
});

it('throws on idempotency conflict and writes nothing', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->andReturn(IdempotencyState::Conflict);

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldNotReceive('insertIgnoringDuplicates');

    $action = new SendBulkNotificationAction($store, $repo, Mockery::mock(OutboxRepository::class), passthroughTx(), allowAllLimiter(), recipientLimit());
    $action->execute(bulkDto());
})->throws(IdempotencyConflict::class);

it('returns the cached result on a duplicate', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->andReturn(IdempotencyState::Duplicate);
    $store->shouldReceive('get')->andReturn(['batch_id' => 'b-1', 'accepted_count' => 3]);

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldNotReceive('insertIgnoringDuplicates');

    $action = new SendBulkNotificationAction($store, $repo, Mockery::mock(OutboxRepository::class), passthroughTx(), allowAllLimiter(), recipientLimit());
    $result = $action->execute(bulkDto());

    expect($result->batchId)->toBe('b-1')->and($result->acceptedCount)->toBe(3);
});

it('returns the cached result once it appears on retry', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->andReturn(IdempotencyState::Duplicate);
    // 1-е чтение пусто (первый запрос ещё в транзакции), на ретрае кэш появился
    $store->shouldReceive('get')->twice()->andReturn(null, ['batch_id' => 'b-2', 'accepted_count' => 1]);

    $action = new SendBulkNotificationAction(
        $store,
        Mockery::mock(NotificationRepository::class),
        Mockery::mock(OutboxRepository::class),
        passthroughTx(),
        allowAllLimiter(),
        recipientLimit(),
    );
    $result = $action->execute(bulkDto());

    expect($result->batchId)->toBe('b-2')->and($result->acceptedCount)->toBe(1);
});

it('throws in-progress when a duplicate cache never appears', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->andReturn(IdempotencyState::Duplicate);
    $store->shouldReceive('get')->andReturn(null);

    $action = new SendBulkNotificationAction(
        $store,
        Mockery::mock(NotificationRepository::class),
        Mockery::mock(OutboxRepository::class),
        passthroughTx(),
        allowAllLimiter(),
        recipientLimit(),
    );
    $action->execute(bulkDto());
})->throws(IdempotencyInProgress::class);

it('dedups recipients within the request', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->andReturn(IdempotencyState::Fresh);
    $store->shouldReceive('remember');

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('insertIgnoringDuplicates')->once()
        ->andReturnUsing(function (array $rows): array {
            expect($rows)->toHaveCount(2); // r1, r1, r2 → 2 уникальных

            return array_column($rows, 'uuid');
        });

    $outbox = Mockery::mock(OutboxRepository::class);
    $outbox->shouldReceive('insertBatch');

    $action = new SendBulkNotificationAction($store, $repo, $outbox, passthroughTx(), allowAllLimiter(), recipientLimit());
    $result = $action->execute(bulkDto(['r1', 'r1', 'r2']));

    expect($result->acceptedCount)->toBe(2);
});

it('creates outbox rows only for actually inserted notifications', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->andReturn(IdempotencyState::Fresh);
    $store->shouldReceive('remember');

    // вставился только первый из двух (второй — дубль на уровне PG)
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('insertIgnoringDuplicates')
        ->andReturnUsing(fn (array $rows) => [array_column($rows, 'uuid')[0]]);

    $outbox = Mockery::mock(OutboxRepository::class);
    $outbox->shouldReceive('insertBatch')->once()
        ->with(Mockery::on(fn (array $rows): bool => count($rows) === 1));

    $action = new SendBulkNotificationAction($store, $repo, $outbox, passthroughTx(), allowAllLimiter(), recipientLimit());
    $result = $action->execute(bulkDto(['r1', 'r2']));

    expect($result->acceptedCount)->toBe(1);
});

it('skips recipients that exceed the per-recipient limit', function (): void {
    $store = Mockery::mock(IdempotencyStore::class);
    $store->shouldReceive('reserve')->andReturn(IdempotencyState::Fresh);
    $store->shouldReceive('remember');

    // лимитер пропускает r1 и отклоняет r2
    $limiter = Mockery::mock(RateLimiter::class);
    $limiter->shouldReceive('allow')->andReturnUsing(fn (string $key): bool => str_contains($key, 'r1'));

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('insertIgnoringDuplicates')->once()
        ->andReturnUsing(function (array $rows): array {
            expect($rows)->toHaveCount(1)
                ->and($rows[0]['recipient_uuid'])->toBe('r1');

            return array_column($rows, 'uuid');
        });

    $outbox = Mockery::mock(OutboxRepository::class);
    $outbox->shouldReceive('insertBatch')->once();

    $action = new SendBulkNotificationAction($store, $repo, $outbox, passthroughTx(), $limiter, recipientLimit());
    $result = $action->execute(bulkDto(['r1', 'r2']));

    expect($result->acceptedCount)->toBe(1);
});