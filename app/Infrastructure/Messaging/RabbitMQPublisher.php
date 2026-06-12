<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Domain\Messaging\MessagePublisher;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;

final class RabbitMQPublisher implements MessagePublisher
{
    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly AmqpConnectionFactory $factory,
        private readonly string $workExchange,
        private readonly string $retryExchange,
        private readonly int $backoffLevels,
    ) {}

    /**
     * @param string $queue
     * @param array  $payload
     *
     * @return void
     * @throws \JsonException
     */
    public function publish(string $queue, array $payload): void
    {
        $this->basicPublish($this->workExchange, $queue, $payload);
    }

    /**
     * @param string $queue
     * @param array  $payload
     * @param int    $attempt
     *
     * @return void
     * @throws \JsonException
     */
    public function publishRetry(string $queue, array $payload, int $attempt): void
    {
        $level = max(0, min($attempt - 1, $this->backoffLevels - 1));

        $this->basicPublish($this->retryExchange, sprintf('%s.%d', $queue, $level), $payload);
    }

    /**
     * @param string                 $exchange
     * @param string                 $routingKey
     * @param  array<string, mixed>  $payload
     *
     * @return void
     * @throws \JsonException
     */
    private function basicPublish(string $exchange, string $routingKey, array $payload): void
    {
        $message = new AMQPMessage(
            json_encode($payload, JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ],
        );

        $this->channel()->basic_publish($message, $exchange, $routingKey);
    }

    /**
     * @return \PhpAmqpLib\Channel\AMQPChannel
     */
    private function channel(): AMQPChannel
    {
        if (! $this->channel instanceof AMQPChannel || ! $this->channel->is_open()) {
            $this->channel = $this->factory->connection()->channel();
        }

        return $this->channel;
    }
}
