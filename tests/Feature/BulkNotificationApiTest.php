<?php

declare(strict_types=1);

use App\Models\Notification;
use App\Models\Outbox;
use Illuminate\Support\Str;


function bulkPayload(array $overrides = []): array
{
    return array_merge([
        'channel' => 'sms',
        'priority' => 'transactional',
        'message' => 'hi',
        'recipient_ids' => [(string) Str::uuid7(), (string) Str::uuid7()],
    ], $overrides);
}

it('accepts a bulk request and writes notifications and outbox', function (): void {
    $response = $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', bulkPayload());

    $response->assertStatus(202)->assertJsonStructure(['batch_id', 'accepted_count']);

    expect($response->json('accepted_count'))->toBe(2)
        ->and(Notification::count())->toBe(2)
        ->and(Outbox::count())->toBe(2);
});

it('returns the same batch for a duplicate request and inserts once', function (): void {
    $key = (string) Str::uuid7();
    $payload = bulkPayload();

    $first = $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/notifications/bulk', $payload)->assertStatus(202);
    $second = $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/notifications/bulk', $payload)->assertStatus(202);

    expect($second->json('batch_id'))->toBe($first->json('batch_id'))
        ->and(Notification::count())->toBe(2);
});

it('returns 409 on the same key with a different payload', function (): void {
    $key = (string) Str::uuid7();
    $recipients = [(string) Str::uuid7()];

    $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/notifications/bulk', bulkPayload(['message' => 'a', 'recipient_ids' => $recipients]))
        ->assertStatus(202);

    $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/notifications/bulk', bulkPayload(['message' => 'b', 'recipient_ids' => $recipients]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'idempotency_conflict');
});

it('dedups duplicate recipients within a request', function (): void {
    $rid = (string) Str::uuid7();

    $response = $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', bulkPayload(['recipient_ids' => [$rid, $rid]]))
        ->assertStatus(202);

    expect($response->json('accepted_count'))->toBe(1)
        ->and(Notification::count())->toBe(1);
});

it('requires an idempotency key', function (): void {
    $this->postJson('/api/v1/notifications/bulk', bulkPayload())
        ->assertStatus(400)
        ->assertJsonPath('code', 'idempotency_key_required');
});

it('validates the payload', function (): void {
    $this->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', bulkPayload(['channel' => 'telegram']))
        ->assertStatus(422);
});
