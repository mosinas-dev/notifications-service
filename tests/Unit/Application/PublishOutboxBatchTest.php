<?php

declare(strict_types=1);

use App\Application\Outbox\PublishOutboxBatch;
use App\Domain\Messaging\MessagePublisher;
use App\Domain\Outbox\OutboxRepository;
use App\Models\Outbox;

function outboxEntry(string $uuid, string $routingKey): Outbox
{
    $entry = new Outbox([
        'routing_key' => $routingKey,
        'payload' => ['notification_uuid' => $uuid],
    ]);
    $entry->uuid = $uuid;

    return $entry;
}

it('returns zero and publishes nothing when the outbox is empty', function (): void {
    $outbox = Mockery::mock(OutboxRepository::class);
    $outbox->shouldReceive('claimUnpublished')->andReturn([]);
    $outbox->shouldNotReceive('markPublished');

    $publisher = Mockery::mock(MessagePublisher::class);
    $publisher->shouldNotReceive('publish');

    $published = (new PublishOutboxBatch($outbox, $publisher))->execute(100);

    expect($published)->toBe(0);
});

it('publishes each entry and marks them published', function (): void {
    $entries = [outboxEntry('a', 'transactional'), outboxEntry('b', 'marketing')];

    $outbox = Mockery::mock(OutboxRepository::class);
    $outbox->shouldReceive('claimUnpublished')->andReturn($entries);
    $outbox->shouldReceive('markPublished')->once()->with(['a', 'b']);

    $publisher = Mockery::mock(MessagePublisher::class);
    $publisher->shouldReceive('publish')->once()->with('transactional', ['notification_uuid' => 'a']);
    $publisher->shouldReceive('publish')->once()->with('marketing', ['notification_uuid' => 'b']);

    $published = (new PublishOutboxBatch($outbox, $publisher))->execute(100);

    expect($published)->toBe(2);
});

it('marks already-published entries even if a later publish throws', function (): void {
    $entries = [outboxEntry('a', 'transactional'), outboxEntry('b', 'marketing')];

    $outbox = Mockery::mock(OutboxRepository::class);
    $outbox->shouldReceive('claimUnpublished')->andReturn($entries);
    // 'a' успели опубликовать → должно попасть в markPublished, несмотря на сбой на 'b'
    $outbox->shouldReceive('markPublished')->once()->with(['a']);

    $publisher = Mockery::mock(MessagePublisher::class);
    $publisher->shouldReceive('publish')->once()->with('transactional', ['notification_uuid' => 'a']);
    $publisher->shouldReceive('publish')->once()->with('marketing', ['notification_uuid' => 'b'])
        ->andThrow(new RuntimeException('broker down'));

    expect(fn () => (new PublishOutboxBatch($outbox, $publisher))->execute(100))
        ->toThrow(RuntimeException::class);
});
