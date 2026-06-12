<?php

declare(strict_types=1);

use App\Domain\Notification\Channel;
use App\Domain\Provider\Provider;
use App\Infrastructure\Providers\ProviderFactory;

it('resolves the provider registered for a channel', function (): void {
    $sms = Mockery::mock(Provider::class);
    $email = Mockery::mock(Provider::class);

    $factory = new ProviderFactory(['sms' => $sms, 'email' => $email]);

    expect($factory->for(Channel::Sms))->toBe($sms)
        ->and($factory->for(Channel::Email))->toBe($email);
});

it('throws when no provider is registered for a channel', function (): void {
    (new ProviderFactory(['sms' => Mockery::mock(Provider::class)]))->for(Channel::Email);
})->throws(InvalidArgumentException::class);
