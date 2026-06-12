<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging\Consumers;

use App\Application\Consumer\ProcessNotification;
use App\Infrastructure\Messaging\AmqpConnectionFactory;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

abstract class AbstractConsumer
{
    private bool $shouldStop = false;

    public function __construct(
        private readonly AmqpConnectionFactory $factory,
        private readonly ProcessNotification $processor,
        private readonly string $queue,
        private readonly int $prefetch,
    ) {}

    public function consume(): void
    {
        $channel = $this->factory->connection()->channel();
        $channel->basic_qos(0, $this->prefetch, false);
        $channel->basic_consume(
            $this->queue,
            '',
            false,
            false, // no_ack=false → ручное подтверждение
            false,
            false,
            fn (AMQPMessage $message) => $this->handle($message),
        );

        while (! $this->shouldStop && $channel->is_consuming()) {
            try {
                $channel->wait(null, false, 1);
            } catch (AMQPTimeoutException) {
                // нет сообщений за окно - продолжаем
            }
        }

        $channel->close();
    }

    public function stop(): void
    {
        $this->shouldStop = true;
    }

    private function handle(AMQPMessage $message): void
    {
        try {
            /** @var array{notification_uuid: string} $payload */
            $payload = json_decode($message->getBody(), true, flags: JSON_THROW_ON_ERROR);

            $this->processor->execute($payload['notification_uuid']);

            $message->ack();
        } catch (Throwable) {
            // неожиданная ошибка (БД/брокер/битый payload) -> requeue для повторной обработки
            $message->nack(requeue: true);
        }
    }
}
