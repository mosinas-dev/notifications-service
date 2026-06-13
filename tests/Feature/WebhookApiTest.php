<?php

declare(strict_types=1);

use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Models\Notification;
use Illuminate\Support\Str;

/**
 * Создать уведомление и перевести его в sent с заданным external_id; вернуть uuid.
 */
function seedSent(string $externalId): string
{
    test()->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'hi',
            'recipient_ids' => [(string) Str::uuid7()],
        ])->assertStatus(202);

    $notification = Notification::query()->firstOrFail();
    $notification->external_id = $externalId;
    app(NotificationRepository::class)
        ->applyTransition(
            $notification,
            NotificationStatus::Sent,
            ['external_id' => $externalId]
        );

    return $notification->uuid;
}

it('moves a sent notification to delivered via webhook', function (): void {
    $uuid = seedSent('ext_demo');

    $this->postJson('/api/v1/providers/webhook', ['external_id' => 'ext_demo', 'status' => 'delivered'])
        ->assertStatus(200);

    expect(Notification::find($uuid)->status)->toBe(NotificationStatus::Delivered);
});

it('is idempotent on repeated webhooks', function (): void {
    $uuid = seedSent('ext_demo');

    $this->postJson('/api/v1/providers/webhook', ['external_id' => 'ext_demo', 'status' => 'delivered'])->assertStatus(200);
    $this->postJson('/api/v1/providers/webhook', ['external_id' => 'ext_demo', 'status' => 'delivered'])->assertStatus(200);

    expect(Notification::find($uuid)->status)->toBe(NotificationStatus::Delivered);
});

it('returns 200 and ignores an unknown external_id', function (): void {
    $this->postJson('/api/v1/providers/webhook', ['external_id' => 'does-not-exist', 'status' => 'delivered'])
        ->assertStatus(200);
});
