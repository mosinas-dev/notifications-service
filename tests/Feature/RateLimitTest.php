<?php

declare(strict_types=1);

use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

function bulkTo(string $recipient): TestResponse
{
    return test()->withHeader('Idempotency-Key', (string) Str::uuid7())
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'hi',
            'recipient_ids' => [$recipient],
        ]);
}

it('throttles a recipient after the per-recipient limit (real Redis)', function (): void {
    config(['ratelimit.recipient.max' => 2, 'ratelimit.recipient.window' => 3600]);

    $recipient = (string) Str::uuid7();

    // лимит 2 за окно: первые два приняты, третий отсеян (accepted_count = 0)
    expect(bulkTo($recipient)->json('accepted_count'))->toBe(1)
        ->and(bulkTo($recipient)->json('accepted_count'))->toBe(1)
        ->and(bulkTo($recipient)->json('accepted_count'))->toBe(0);

    expect(Notification::where('recipient_uuid', $recipient)->count())->toBe(2);
});

it('returns 429 when the ingress rate limit is exceeded', function (): void {
    config(['ratelimit.ingress.max' => 2]);

    bulkTo((string) Str::uuid7())->assertStatus(202);
    bulkTo((string) Str::uuid7())->assertStatus(202);
    bulkTo((string) Str::uuid7())->assertStatus(429);
});