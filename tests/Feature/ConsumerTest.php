<?php

declare(strict_types=1);

use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Infrastructure\Messaging\AmqpConnectionFactory;
use App\Infrastructure\Messaging\Consumers\TransactionalConsumer;
use App\Models\Notification;
use Illuminate\Support\Str;
use PhpAmqpLib\Message\AMQPMessage;

function queuedUuid(): string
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

function publishToWork(string $body): void
{
    $channel = app(AmqpConnectionFactory::class)->connection()->channel();
    $channel->basic_publish(
        new AMQPMessage($body, ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]),
        (string) config('rabbitmq.exchanges.work'),
        'transactional',
    );
    $channel->close();
}

it('acks and processes a valid message from the real queue', function (): void {
    $this->setProviderFailureRate(0.0);
    $uuid = queuedUuid();

    publishToWork(json_encode([
        'notification_uuid' => $uuid,
        'channel' => 'sms',
        'priority' => 'transactional',
    ], JSON_THROW_ON_ERROR));

    app(TransactionalConsumer::class)->consume(1);

    expect(Notification::find($uuid)->status)->toBe(NotificationStatus::Sent)
        ->and($this->queueDepth((string) config('rabbitmq.queues.transactional')))->toBe(0);
});

it('dead-letters an unparseable message instead of looping forever', function (): void {
    publishToWork('{ broken json');

    app(TransactionalConsumer::class)->consume(1);

    // битое сообщение не зациклился в очереди, а уходит в dead-очередь
    expect($this->queueDepth((string) config('rabbitmq.queues.transactional')))->toBe(0)
        ->and($this->queueDepth((string) config('rabbitmq.queues.dead')))->toBe(1);
});

it('requeues a message on a transient error instead of acking it', function (): void {
    $uuid = queuedUuid();

    publishToWork(json_encode([
        'notification_uuid' => $uuid,
        'channel' => 'sms',
        'priority' => 'transactional',
    ], JSON_THROW_ON_ERROR));

    // транзиентный сбой инфраструктуры: lockForUpdate падает → handle() делает nack(requeue)
    app()->bind(NotificationRepository::class, function (): NotificationRepository {
        $repo = Mockery::mock(NotificationRepository::class);
        $repo->shouldReceive('lockForUpdate')->andThrow(new RuntimeException('db blip'));

        return $repo;
    });

    app(TransactionalConsumer::class)->consume(1);

    // сообщение не подтверждено — вернулось в очередь (не потеряно, не обработано)
    expect(Notification::find($uuid)->status)->toBe(NotificationStatus::Queued)
        ->and($this->queueDepth((string) config('rabbitmq.queues.transactional')))->toBeGreaterThan(0);
});
