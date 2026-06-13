<?php

declare(strict_types=1);

use App\Application\Consumer\ProcessNotification;
use App\Application\Outbox\PublishOutboxBatch;
use App\Domain\Notification\NotificationStatus;
use App\Models\Notification;
use Illuminate\Support\Str;

it('moves a notification to sent through relay and consumer', function (): void {
    $this->setProviderFailureRate(0.0);

    $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'hi',
            'recipient_ids' => [(string) Str::uuid7()],
        ])->assertStatus(202);

    // relay публикует из outbox в RabbitMQ
    app(PublishOutboxBatch::class)->execute(100);

    // consumer обрабатывает сообщение из реальной очереди
    $message = $this->popMessage(config('rabbitmq.queues.transactional'));
    expect($message)->not->toBeNull();

    $uuid = json_decode($message->getBody(), true, flags: JSON_THROW_ON_ERROR)['notification_uuid'];
    app(ProcessNotification::class)->execute($uuid);

    $notification = Notification::find($uuid);
    expect($notification->status)->toBe(NotificationStatus::Sent)
        ->and($notification->external_id)->toStartWith('sms_')
        ->and($notification->auditLogs()->count())->toBe(1); // queued → sent
});
