<?php

declare(strict_types=1);

use App\Application\Consumer\ProcessNotification;
use App\Domain\Messaging\MessagePublisher;
use App\Domain\Notification\Channel;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Notification\Priority;
use App\Domain\Provider\Exceptions\ProviderException;
use App\Domain\Provider\Provider;
use App\Domain\Provider\ProviderRegistry;
use App\Models\Notification;

function queuedNotification(int $attempts = 0): Notification
{
    $n = new Notification([
        'channel' => Channel::Sms,
        'priority' => Priority::Transactional,
        'message' => 'hi',
        'status' => NotificationStatus::Queued,
    ]);
    $n->uuid = 'n-1';
    $n->attempts = $attempts;

    return $n;
}

function registryReturning(Provider $provider): ProviderRegistry
{
    $registry = Mockery::mock(ProviderRegistry::class);
    $registry->shouldReceive('for')->andReturn($provider);

    return $registry;
}

it('is a no-op when the notification is missing', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdate')->once()->andReturn(null);
    $repo->shouldNotReceive('applyTransition');

    $action = new ProcessNotification($repo, Mockery::mock(ProviderRegistry::class), Mockery::mock(MessagePublisher::class), passthroughTx(), 5);
    $action->execute('n-1');
});

it('is a no-op when the notification is not queued (idempotent)', function (NotificationStatus $status): void {
    $n = queuedNotification();
    $n->status = $status;

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdate')->once()->andReturn($n);
    $repo->shouldNotReceive('applyTransition');

    $action = new ProcessNotification($repo, Mockery::mock(ProviderRegistry::class), Mockery::mock(MessagePublisher::class), passthroughTx(), 5);
    $action->execute('n-1');
})->with([
    'sent' => [NotificationStatus::Sent],
    'delivered' => [NotificationStatus::Delivered],
    'failed' => [NotificationStatus::Failed],
]);

it('transitions to sent and sets external_id on success', function (): void {
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('send')->once()->andReturn('ext_1');

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdate')->andReturn(queuedNotification());
    $repo->shouldReceive('applyTransition')->once()->with(
        Mockery::on(fn (Notification $n): bool => $n->external_id === 'ext_1'),
        NotificationStatus::Sent,
        Mockery::on(fn (array $meta): bool => ($meta['external_id'] ?? null) === 'ext_1'),
    );

    (new ProcessNotification($repo, registryReturning($provider), Mockery::mock(MessagePublisher::class), passthroughTx(), 5))->execute('n-1');
});

it('increments attempts, requeues with backoff and records the error when attempts remain', function (): void {
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('send')->andThrow(new ProviderException('boom'));

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdate')->andReturn(queuedNotification(0));
    $repo->shouldReceive('applyTransition')->once()->with(
        Mockery::on(fn (Notification $n): bool => $n->attempts === 1 && $n->last_error === 'boom'),
        NotificationStatus::Queued,
        Mockery::on(fn (array $meta): bool => $meta['attempt'] === 1 && ($meta['retry'] ?? false) === true && isset($meta['error'])),
    );

    $publisher = Mockery::mock(MessagePublisher::class);
    $publisher->shouldReceive('publishRetry')->once()->with('transactional', Mockery::type('array'), 1);

    (new ProcessNotification($repo, registryReturning($provider), $publisher, passthroughTx(), 5))->execute('n-1');
});

it('fails terminally and records the error when attempts are exhausted', function (): void {
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('send')->andThrow(new ProviderException('boom'));

    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdate')->andReturn(queuedNotification(4)); // attempt станет 5 = max
    $repo->shouldReceive('applyTransition')->once()->with(
        Mockery::on(fn (Notification $n): bool => $n->attempts === 5 && $n->last_error === 'boom'),
        NotificationStatus::Failed,
        Mockery::on(fn (array $meta): bool => $meta['attempt'] === 5 && isset($meta['error'])),
    );

    $publisher = Mockery::mock(MessagePublisher::class);
    $publisher->shouldNotReceive('publishRetry');

    (new ProcessNotification($repo, registryReturning($provider), $publisher, passthroughTx(), 5))->execute('n-1');
});
