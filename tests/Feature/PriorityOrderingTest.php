<?php

declare(strict_types=1);

use App\Application\Consumer\ProcessNotification;
use App\Application\Outbox\PublishOutboxBatch;
use App\Domain\Notification\NotificationStatus;
use App\Models\Notification;
use Illuminate\Support\Str;

it('processes transactional independently of a marketing backlog', function (): void {
    $this->setProviderFailureRate(0.0);

    // маркетинговый бэклог (3)
    $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'm',
            'recipient_ids' => [(string) Str::uuid7(), (string) Str::uuid7(), (string) Str::uuid7()],
        ])->assertStatus(202);

    // один транзакционный
    $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 't',
            'recipient_ids' => [(string) Str::uuid7()],
        ])->assertStatus(202);

    app(PublishOutboxBatch::class)->execute(100);

    // обрабатываем ТОЛЬКО транзакционную очередь
    $message = $this->popMessage(config('rabbitmq.queues.transactional'));
    expect($message)->not->toBeNull();

    $uuid = json_decode($message->getBody(), true, flags: JSON_THROW_ON_ERROR)['notification_uuid'];
    app(ProcessNotification::class)->execute($uuid);

    // транзакционное отправлено, маркетинг всё ещё ждёт (не блокирует транзакционные)
    expect(Notification::where('priority', 'transactional')->first()->status)->toBe(NotificationStatus::Sent)
        ->and(Notification::where('priority', 'marketing')->where('status', 'queued')->count())->toBe(3);
});