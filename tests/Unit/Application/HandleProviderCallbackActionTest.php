<?php

declare(strict_types=1);

use App\Application\Actions\HandleProviderCallback\HandleProviderCallbackAction;
use App\Application\Actions\HandleProviderCallback\ProviderCallbackDto;
use App\Domain\Notification\Channel;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Notification\Priority;
use App\Models\Notification;

function notificationWithStatus(NotificationStatus $status): Notification
{
    $n = new Notification([
        'channel' => Channel::Sms,
        'priority' => Priority::Transactional,
        'message' => 'hi',
        'status' => $status,
    ]);
    $n->uuid = 'n-1';
    $n->external_id = 'ext_1';

    return $n;
}

it('is a no-op when no notification matches external_id', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdateByExternalId')->once()->andReturn(null);
    $repo->shouldNotReceive('applyTransition');

    (new HandleProviderCallbackAction($repo, passthroughTx()))->execute(new ProviderCallbackDto('ext_1', 'delivered'));
});

it('moves sent to delivered', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdateByExternalId')->andReturn(notificationWithStatus(NotificationStatus::Sent));
    $repo->shouldReceive('applyTransition')->once()
        ->with(Mockery::type(Notification::class), NotificationStatus::Delivered, Mockery::any());

    (new HandleProviderCallbackAction($repo, passthroughTx()))->execute(new ProviderCallbackDto('ext_1', 'delivered'));
});

it('moves sent to failed on a negative status', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdateByExternalId')->andReturn(notificationWithStatus(NotificationStatus::Sent));
    $repo->shouldReceive('applyTransition')->once()
        ->with(Mockery::type(Notification::class), NotificationStatus::Failed, Mockery::any());

    (new HandleProviderCallbackAction($repo, passthroughTx()))->execute(new ProviderCallbackDto('ext_1', 'rejected'));
});

it('is idempotent when already delivered', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdateByExternalId')->once()->andReturn(notificationWithStatus(NotificationStatus::Delivered));
    $repo->shouldNotReceive('applyTransition');

    (new HandleProviderCallbackAction($repo, passthroughTx()))->execute(new ProviderCallbackDto('ext_1', 'delivered'));
});

it('ignores an early webhook while the notification is still queued', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdateByExternalId')->once()->andReturn(notificationWithStatus(NotificationStatus::Queued));
    $repo->shouldNotReceive('applyTransition');

    (new HandleProviderCallbackAction($repo, passthroughTx()))->execute(new ProviderCallbackDto('ext_1', 'delivered'));
});

it('ignores an unknown provider status', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('lockForUpdateByExternalId')->once()->andReturn(notificationWithStatus(NotificationStatus::Sent));
    $repo->shouldNotReceive('applyTransition');

    (new HandleProviderCallbackAction($repo, passthroughTx()))->execute(new ProviderCallbackDto('ext_1', 'something-weird'));
});
