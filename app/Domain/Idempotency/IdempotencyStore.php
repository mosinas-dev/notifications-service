<?php

declare(strict_types=1);

namespace App\Domain\Idempotency;

interface IdempotencyStore
{
    /**
     * @param string $key
     * @param string $payloadHash
     *
     * @return \App\Domain\Idempotency\IdempotencyState
     */
    public function reserve(string $key, string $payloadHash): IdempotencyState;

    /**
     * @param string                 $key
     * @param  array<string, mixed>  $result
     *
     * @return void
     */
    public function remember(string $key, array $result): void;

    /**
     * @param string $key
     *
     * @return void
     */
    public function release(string $key): void;

    /**
     * @param string $key
     *
     * @return array<string, mixed>|null
     */
    public function get(string $key): ?array;
}
