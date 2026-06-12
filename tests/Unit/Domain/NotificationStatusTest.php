<?php

declare(strict_types=1);

use App\Domain\Notification\NotificationStatus as S;

it('marks delivered and failed as terminal', function (): void {
    expect(S::Delivered->isTerminal())->toBeTrue()
        ->and(S::Failed->isTerminal())->toBeTrue();
});

it('marks queued and sent as non-terminal', function (): void {
    expect(S::Queued->isTerminal())->toBeFalse()
        ->and(S::Sent->isTerminal())->toBeFalse();
});