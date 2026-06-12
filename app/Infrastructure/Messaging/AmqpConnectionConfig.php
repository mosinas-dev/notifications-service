<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;


final readonly class AmqpConnectionConfig
{
    public function __construct(
        public string $host,
        public int $port,
        public string $user,
        public string $password,
        public string $vhost = '/',
        public int $heartbeat = 30,
        public float $connectionTimeout = 3.0,
        public float $readWriteTimeout = 130.0,
    ) {}
}
