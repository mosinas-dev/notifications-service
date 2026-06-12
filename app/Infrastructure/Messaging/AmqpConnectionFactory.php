<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use PhpAmqpLib\Connection\AMQPStreamConnection;

final class AmqpConnectionFactory
{
    private ?AMQPStreamConnection $connection = null;

    /**
     * @param \App\Infrastructure\Messaging\AmqpConnectionConfig $config
     */
    public function __construct(
        private readonly AmqpConnectionConfig $config,
    ) {}

    /**
     * @return \PhpAmqpLib\Connection\AMQPStreamConnection
     * @throws \Exception
     */
    public function connection(): AMQPStreamConnection
    {
        if ($this->connection instanceof AMQPStreamConnection && $this->connection->isConnected()) {
            return $this->connection;
        }

        return $this->connection = new AMQPStreamConnection(
            host: $this->config->host,
            port: $this->config->port,
            user: $this->config->user,
            password: $this->config->password,
            vhost: $this->config->vhost,
            connection_timeout: $this->config->connectionTimeout,
            read_write_timeout: $this->config->readWriteTimeout,
            heartbeat: $this->config->heartbeat,
        );
    }

    /**
     * @return void
     * @throws \Exception
     */
    public function close(): void
    {
        $this->connection?->close();
        $this->connection = null;
    }
}
