<?php

declare(strict_types=1);

use App\Application\Actions\SendBulkNotification\BulkNotificationDto;
use App\Application\Actions\SendBulkNotification\BulkNotificationResult;
use App\Domain\Notification\Channel;
use App\Domain\Notification\Priority;

it('produces a payload hash independent of recipient order', function (): void {
    $a = new BulkNotificationDto('k1', Channel::Sms, Priority::Transactional, 'hi', ['b', 'a', 'c']);
    $b = new BulkNotificationDto('k1', Channel::Sms, Priority::Transactional, 'hi', ['a', 'c', 'b']);

    expect($a->payloadHash())->toBe($b->payloadHash());
});

it('changes the payload hash when a business field changes', function (): void {
    $base = new BulkNotificationDto('k1', Channel::Sms, Priority::Transactional, 'hi', ['a']);

    $message = new BulkNotificationDto('k1', Channel::Sms, Priority::Transactional, 'bye', ['a']);
    $channel = new BulkNotificationDto('k1', Channel::Email, Priority::Transactional, 'hi', ['a']);
    $priority = new BulkNotificationDto('k1', Channel::Sms, Priority::Marketing, 'hi', ['a']);

    expect($base->payloadHash())->not->toBe($message->payloadHash())
        ->and($base->payloadHash())->not->toBe($channel->payloadHash())
        ->and($base->payloadHash())->not->toBe($priority->payloadHash());
});

it('round-trips the result through array', function (): void {
    $result = new BulkNotificationResult('batch-1', 5);

    expect($result->toArray())->toBe(['batch_id' => 'batch-1', 'accepted_count' => 5])
        ->and(BulkNotificationResult::fromArray($result->toArray()))
        ->toEqual($result);
});