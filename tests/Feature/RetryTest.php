<?php

declare(strict_types=1);

use App\Application\Consumer\ProcessNotification;
use App\Application\Outbox\PublishOutboxBatch;
use App\Domain\Notification\NotificationStatus;
use App\Infrastructure\Messaging\Consumers\TransactionalConsumer;
use App\Models\Notification;
use Illuminate\Support\Str;

/**
 * Создать одно queued-уведомление, вернуть его uuid.
 */
function seedQueued(): string
{
    test()->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'hi',
            'recipient_ids' => [(string) Str::uuid7()],
        ])->assertStatus(202);

    return (string) Notification::query()->value('uuid');
}

it('counts attempts and fails terminally after max_attempts', function (): void {
    $this->setProviderFailureRate(1.0);
    $uuid = seedQueued();

    // число попыток берём из конфига — тест не рассинхронится при смене max_attempts
    $max = (int) config('rabbitmq.max_attempts');
    for ($i = 0; $i < $max; $i++) {
        app(ProcessNotification::class)->execute($uuid);
    }

    $notification = Notification::find($uuid);
    expect($notification->status)->toBe(NotificationStatus::Failed)
        ->and($notification->attempts)->toBe($max)
        ->and($notification->last_error)->not->toBeNull();
});

it('eventually succeeds after a transient failure', function (): void {
    $uuid = seedQueued();

    $this->setProviderFailureRate(1.0);
    app(ProcessNotification::class)->execute($uuid);
    expect(Notification::find($uuid)->status)->toBe(NotificationStatus::Queued)
        ->and(Notification::find($uuid)->attempts)->toBe(1);

    $this->setProviderFailureRate(0.0);
    app(ProcessNotification::class)->execute($uuid);
    expect(Notification::find($uuid)->status)->toBe(NotificationStatus::Sent);
});

it('redelivers through the real retry queue and DLX after a provider failure', function (): void {
    $this->setProviderFailureRate(1.0);
    $uuid = seedQueued();

    // публикуем в work-очередь реальным relay и обрабатываем 1 сообщение реальным consumer'ом
    app(PublishOutboxBatch::class)->execute(100);
    app(TransactionalConsumer::class)->consume(1);

    $workQueue = (string) config('rabbitmq.queues.transactional');
    $retryQueue = config('rabbitmq.exchanges.retry').'.transactional.0';

    // провайдер упал → consumer переложил сообщение в retry-очередь, work пуст
    expect(Notification::find($uuid)->status)->toBe(NotificationStatus::Queued)
        ->and(Notification::find($uuid)->attempts)->toBe(1)
        ->and($this->queueDepth($retryQueue))->toBe(1)
        ->and($this->queueDepth($workQueue))->toBe(0);

    // ждём TTL уровня 0 (backoff[0]) — DLX возвращает сообщение в work-очередь
    $ttlMs = (int) config('rabbitmq.backoff_ms')[0];
    usleep(($ttlMs + 500) * 1000);

    expect($this->queueDepth($retryQueue))->toBe(0)
        ->and($this->queueDepth($workQueue))->toBe(1);
});