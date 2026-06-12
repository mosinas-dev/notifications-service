<?php

declare(strict_types=1);

use App\Domain\Notification\Exceptions\InvalidStateTransition;
use App\Domain\Notification\NotificationStatus as S;
use App\Domain\Notification\StateMachine;

beforeEach(function (): void {
    $this->sm = new StateMachine();
});

it('allows queued to sent, failed and queued (retry)', function (): void {
    expect($this->sm->canTransition(S::Queued, S::Sent))->toBeTrue()
        ->and($this->sm->canTransition(S::Queued, S::Failed))->toBeTrue()
        ->and($this->sm->canTransition(S::Queued, S::Queued))->toBeTrue();
});

it('allows sent to delivered and failed', function (): void {
    expect($this->sm->canTransition(S::Sent, S::Delivered))->toBeTrue()
        ->and($this->sm->canTransition(S::Sent, S::Failed))->toBeTrue();
});

it('forbids skipping sent (queued to delivered)', function (): void {
    expect($this->sm->canTransition(S::Queued, S::Delivered))->toBeFalse();
});

it('treats delivered and failed as terminal', function (): void {
    foreach (S::cases() as $to) {
        expect($this->sm->canTransition(S::Delivered, $to))->toBeFalse()
            ->and($this->sm->canTransition(S::Failed, $to))->toBeFalse();
    }
});

it('throws InvalidStateTransition on a forbidden transition', function (): void {
    $this->sm->assertCanTransition(S::Failed, S::Sent);
})->throws(InvalidStateTransition::class);

it('does not throw on an allowed transition', function (): void {
    $this->sm->assertCanTransition(S::Sent, S::Delivered);
})->throwsNoExceptions();
