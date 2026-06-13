<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Domain\Messaging\MessagePublisher;
use ErrorException;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Exception\AMQPExceptionInterface;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

final class RabbitMQPublisher implements MessagePublisher
{
    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly AmqpConnectionFactory $factory,
        private readonly string $workExchange,
        private readonly string $retryExchange,
        private readonly int $backoffLevels,
        private readonly float $confirmTimeout,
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

        try {
            $this->send($message, $exchange, $routingKey);
        } catch (AMQPExceptionInterface | ErrorException) {
            // На простаивающем relay соединение могло протухнуть (missed heartbeat /
            // broken pipe): publisher между публикациями не обслуживает heartbeat.
            // Пересоздаём соединение и повторяем ровно один раз (self-healing).
            $this->reconnect();
            $this->send($message, $exchange, $routingKey);
        }
    }

    /**
     * @param \PhpAmqpLib\Message\AMQPMessage $message
     * @param string                          $exchange
     * @param string                          $routingKey
     *
     * @return void
     */
    private function send(AMQPMessage $message, string $exchange, string $routingKey): void
    {
        $channel = $this->channel();
        $channel->basic_publish($message, $exchange, $routingKey);

        $channel->wait_for_pending_acks($this->confirmTimeout);
    }

    /**
     * Сбросить протухшие канал и соединение, чтобы следующий channel() поднял свежие.
     *
     * @return void
     */
    private function reconnect(): void
    {
        $this->channel = null;

        try {
            $this->factory->close();
        } catch (Throwable) {
            // соединение и так мёртвое — игнорируем
        }
    }

    /**
     * @return \PhpAmqpLib\Channel\AMQPChannel
     */
    private function channel(): AMQPChannel
    {
        if (! $this->channel instanceof AMQPChannel || ! $this->channel->is_open()) {
            $this->channel = $this->factory->connection()->channel();
            $this->channel->confirm_select(); // включаем publisher confirms на канале
        }

        return $this->channel;
    }
}
