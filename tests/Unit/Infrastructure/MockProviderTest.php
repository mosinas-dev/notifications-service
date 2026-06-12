<?php

declare(strict_types=1);

use App\Domain\Provider\Exceptions\ProviderException;
use App\Infrastructure\Providers\MockEmailProvider;
use App\Infrastructure\Providers\MockProviderSettings;
use App\Infrastructure\Providers\MockSmsProvider;
use App\Models\Notification;

function noFailSettings(): MockProviderSettings
{
    return new MockProviderSettings(failureRate: 0.0, minDelayMs: 0, maxDelayMs: 0);
}

function alwaysFailSettings(): MockProviderSettings
{
    return new MockProviderSettings(failureRate: 1.0, minDelayMs: 0, maxDelayMs: 0);
}

it('returns a channel-prefixed external id on success', function (): void {
    expect((new MockSmsProvider(noFailSettings()))->send(new Notification()))->toStartWith('sms_')
        ->and((new MockEmailProvider(noFailSettings()))->send(new Notification()))->toStartWith('email_');
});

it('throws a ProviderException when failure rate is 1', function (): void {
    (new MockSmsProvider(alwaysFailSettings()))->send(new Notification());
})->throws(ProviderException::class);

it('never fails when failure rate is 0', function (): void {
    expect(noFailSettings()->shouldFail())->toBeFalse();
});

it('always fails when failure rate is 1', function (): void {
    expect(alwaysFailSettings()->shouldFail())->toBeTrue();
});
