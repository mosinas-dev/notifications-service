<?php

declare(strict_types=1);

use App\Application\Actions\GetRecipientHistory\GetRecipientHistoryAction;
use App\Application\Actions\GetRecipientHistory\HistoryQuery;
use App\Domain\Notification\NotificationRepository;
use App\Models\Notification;

function notificationWithUuid(string $uuid): Notification
{
    $n = new Notification();
    $n->uuid = $uuid;

    return $n;
}

it('slices to the page size and sets next cursor when there is more', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    // limit=2 → action запрашивает limit+1=3; репозиторий вернул 3 → есть ещё
    $repo->shouldReceive('recipientNotifications')->once()
        ->with('rid', null, 3, null)
        ->andReturn([notificationWithUuid('a'), notificationWithUuid('b'), notificationWithUuid('c')]);

    $result = (new GetRecipientHistoryAction($repo))->execute(new HistoryQuery('rid', null, 2, null));

    expect($result->items)->toHaveCount(2)
        ->and($result->nextCursor)->toBe('b');
});

it('returns a null cursor on the last page', function (): void {
    $repo = Mockery::mock(NotificationRepository::class);
    $repo->shouldReceive('recipientNotifications')->once()
        ->with('rid', null, 3, null)
        ->andReturn([notificationWithUuid('a'), notificationWithUuid('b')]);

    $result = (new GetRecipientHistoryAction($repo))->execute(new HistoryQuery('rid', null, 2, null));

    expect($result->items)->toHaveCount(2)
        ->and($result->nextCursor)->toBeNull();
});