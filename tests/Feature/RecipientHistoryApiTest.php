<?php

declare(strict_types=1);

use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Models\Notification;
use Illuminate\Support\Str;

it('returns recipient history with a status timeline', function (): void {
    $recipient = (string) Str::uuid7();

    $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'hi',
            'recipient_ids' => [$recipient],
        ])->assertStatus(202);

    $notification = Notification::query()->firstOrFail();
    $notification->external_id = 'ext_1';
    app(NotificationRepository::class)->applyTransition($notification, NotificationStatus::Sent, ['external_id' => 'ext_1']);

    $response = $this->getJson("/api/v1/recipients/{$recipient}/notifications")->assertStatus(200);

    $response->assertJsonStructure(['items' => [['uuid', 'status', 'timeline']], 'next_cursor']);
    expect($response->json('items.0.status'))->toBe('sent')
        ->and($response->json('items.0.timeline'))->toHaveCount(1); // queued → sent
});

it('filters history by status', function (): void {
    $recipient = (string) Str::uuid7();

    $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'a',
            'recipient_ids' => [$recipient],
        ])->assertStatus(202);

    $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'email',
            'priority' => 'transactional',
            'message' => 'b',
            'recipient_ids' => [$recipient],
        ])->assertStatus(202);

    // одно из двух переводим в sent
    $notification = Notification::query()->firstOrFail();
    $notification->external_id = 'ext_x';
    app(NotificationRepository::class)->applyTransition($notification, NotificationStatus::Sent, []);

    $response = $this->getJson("/api/v1/recipients/{$recipient}/notifications?status=sent")->assertStatus(200);

    expect($response->json('items'))->toHaveCount(1)
        ->and($response->json('items.0.status'))->toBe('sent');
});