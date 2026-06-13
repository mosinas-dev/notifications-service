<?php

declare(strict_types=1);

namespace App\Infrastructure\Idempotency;

use App\Domain\Idempotency\IdempotencyState;
use App\Domain\Idempotency\IdempotencyStore;
use Illuminate\Support\Facades\Redis;

/**
 * Быстрый слой идемпотентности на Redis.
 *
 * На один Idempotency-Key держим два ключа под общим TTL
 *   idempotency:{key}:hash   — хэш payload (маркер резерва, ставится через SET NX),
 *   idempotency:{key}:result — кэш ответа для возврата дублям
 */
final class RedisIdempotencyStore implements IdempotencyStore
{
    private const int TTL_SECONDS = 86_400;

    /**
     * @param string $key
     * @param string $payloadHash
     *
     * @return \App\Domain\Idempotency\IdempotencyState
     */
    public function reserve(string $key, string $payloadHash): IdempotencyState
    {
        $reserved = Redis::set($this->hashKey($key), $payloadHash, 'EX', self::TTL_SECONDS, 'NX');

        if ($reserved) {
            return IdempotencyState::Fresh;
        }

        $stored = Redis::get($this->hashKey($key));

        return $stored === $payloadHash
            ? IdempotencyState::Duplicate
            : IdempotencyState::Conflict;
    }

    /**
     * @param string $key
     * @param array  $result
     *
     * @return void
     * @throws \JsonException
     */
    public function remember(string $key, array $result): void
    {
        Redis::set(
            $this->resultKey($key),
            json_encode($result, JSON_THROW_ON_ERROR),
            'EX', self::TTL_SECONDS
        );
    }

    /**
     * @param string $key
     *
     * @return void
     */
    public function release(string $key): void
    {
        Redis::del($this->hashKey($key), $this->resultKey($key));
    }


    /**
     * @param string $key
     *
     * @return mixed[]|null
     * @throws \JsonException
     */
    public function get(string $key): ?array
    {
        $raw = Redis::get($this->resultKey($key));

        if (! is_string($raw)) {
            return null;
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * @param string $key
     *
     * @return string
     */
    private function hashKey(string $key): string
    {
        return "idempotency:{$key}:hash";
    }

    /**
     * @param string $key
     *
     * @return string
     */
    private function resultKey(string $key): string
    {
        return "idempotency:{$key}:result";
    }
}
