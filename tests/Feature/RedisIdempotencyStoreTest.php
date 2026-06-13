<?php

declare(strict_types=1);

use App\Application\Actions\SendBulkNotification\BulkNotificationDto;
use App\Application\Actions\SendBulkNotification\SendBulkNotificationAction;
use App\Domain\Idempotency\IdempotencyState;
use App\Domain\Idempotency\IdempotencyStore;
use App\Domain\Notification\Channel;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\Priority;
use Illuminate\Support\Str;

it('reserves fresh, then duplicate, then conflict on a real Redis', function (): void {
    $store = app(IdempotencyStore::class);

    $key = (string) Str::uuid7();

    expect($store->reserve($key, 'hash-1'))->toBe(IdempotencyState::Fresh)
        ->and($store->reserve($key, 'hash-1'))->toBe(IdempotencyState::Duplicate)
        ->and($store->reserve($key, 'hash-2'))->toBe(IdempotencyState::Conflict);
});

it('remembers and returns a cached result', function (): void {
    $store = app(IdempotencyStore::class);
    $key = (string) Str::uuid7();
    $store->reserve($key, 'hash');

    $store->remember($key, ['batch_id' => 'b-1', 'accepted_count' => 2]);

    expect($store->get($key))->toBe(['batch_id' => 'b-1', 'accepted_count' => 2]);
});

it('returns null for an unknown key', function (): void {
    expect(app(IdempotencyStore::class)->get((string) Str::uuid7()))->toBeNull();
});

it('frees the reservation when the write fails, so a retry is not stuck for 24h', function (): void {
    $store = app(IdempotencyStore::class);
    $key = (string) Str::uuid7();
    $dto = new BulkNotificationDto($key, Channel::Sms, Priority::Transactional, 'hi', ['r1']);

    app()->bind(NotificationRepository::class, function (): NotificationRepository {
        $repo = Mockery::mock(NotificationRepository::class);
        $repo->shouldReceive('insertIgnoringDuplicates')->andThrow(new RuntimeException('db down'));

        return $repo;
    });

    expect(fn () => app(SendBulkNotificationAction::class)->execute($dto))
        ->toThrow(RuntimeException::class);

    expect($store->reserve($key, $dto->payloadHash()))->toBe(IdempotencyState::Fresh);
});
