<?php

declare(strict_types=1);

use App\Application\Outbox\PublishOutboxBatch;
use App\Models\Outbox;
use Illuminate\Support\Str;

/**
 * Создать уведомление + outbox через bulk-endpoint.
 */
function seedBulk(string $priority = 'transactional', int $recipients = 1): void
{
    $ids = [];
    for ($i = 0; $i < $recipients; $i++) {
        $ids[] = (string) Str::uuid7();
    }

    test()->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => $priority,
            'message' => 'hi',
            'recipient_ids' => $ids,
        ])->assertStatus(202);
}

it('publishes outbox rows to the work queue and marks them published', function (): void {
    seedBulk('transactional');
    expect(Outbox::whereNull('published_at')->count())->toBe(1);

    $published = app(PublishOutboxBatch::class)->execute(100);

    expect($published)->toBe(1)
        ->and(Outbox::whereNull('published_at')->count())->toBe(0)
        ->and(Outbox::whereNotNull('published_at')->count())->toBe(1);

    $message = $this->popMessage(config('rabbitmq.queues.transactional'));
    expect($message)->not->toBeNull();

    $payload = json_decode($message->getBody(), true, flags: JSON_THROW_ON_ERROR);
    expect($payload)->toHaveKey('notification_uuid');
});

it('routes a message to the queue matching its priority', function (): void {
    seedBulk('marketing');
    app(PublishOutboxBatch::class)->execute(100);

    expect($this->popMessage(config('rabbitmq.queues.marketing')))->not->toBeNull()
        ->and($this->popMessage(config('rabbitmq.queues.transactional')))->toBeNull();
});

it('does not publish an already published row twice', function (): void {
    seedBulk('transactional');

    expect(app(PublishOutboxBatch::class)->execute(100))->toBe(1)
        ->and(app(PublishOutboxBatch::class)->execute(100))->toBe(0); // нечего публиковать
});
