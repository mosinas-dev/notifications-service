<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

interface MessagePublisher
{
    /**
     * @param string               $queue
     * @param array<string, mixed> $payload
     *
     * @return void
     */
    public function publish(string $queue, array $payload): void;

    /**
     * @param string                 $queue
     * @param  array<string, mixed>  $payload
     * @param int                    $attempt
     *
     * @return void
     */
    public function publishRetry(string $queue, array $payload, int $attempt): void;
}
