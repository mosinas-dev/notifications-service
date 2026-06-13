<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging\Consumers;

use App\Application\Consumer\ProcessNotification;
use App\Infrastructure\Messaging\AmqpConnectionFactory;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use Throwable;

abstract class AbstractConsumer
{
    private bool $shouldStop = false;

    private ?AMQPChannel $channel = null;

    public function __construct(
        private readonly AmqpConnectionFactory $factory,
        private readonly ProcessNotification $processor,
        private readonly string $queue,
        private readonly int $prefetch,
        private readonly string $deadExchange,
    ) {}

    /**
     * @param int|null $maxMessages В проде null — бесконечный цикл. В тестах задаём число
     *                              сообщений: обработать столько (и выйти, когда очередь
     *                              опустела), чтобы гонять реальную очередь без зависания.
     */
    public function consume(?int $maxMessages = null): void
    {
        $channel = $this->channel = $this->factory->connection()->channel();
        $channel->basic_qos(0, $this->prefetch, false);

        $handled = 0;
        $channel->basic_consume(
            $this->queue,
            '',
            false,
            false, // no_ack=false → ручное подтверждение
            false,
            false,
            function (AMQPMessage $message) use (&$handled): void {
                $this->handle($message);
                $handled++;
            },
        );

        while (! $this->shouldStop && $channel->is_consuming()) {
            if ($maxMessages !== null && $handled >= $maxMessages) {
                break; // тестовый режим: обработали нужное число сообщений
            }

            try {
                $channel->wait(null, false, 1);
            } catch (AMQPTimeoutException) {
                // нет сообщений за окно - продолжаем
                if ($maxMessages !== null) {
                    break; // тестовый режим: очередь опустела
                }
            }
        }

        $channel->close();
        $this->channel = null;
    }

    public function stop(): void
    {
        $this->shouldStop = true;
    }

    private function handle(AMQPMessage $message): void
    {
        try {
            $payload = json_decode($message->getBody(), true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            // битый JSON — невосстановимо: в dead-очередь, иначе вечный requeue
            $this->deadLetter($message, 'invalid_json');

            return;
        }

        if (! is_array($payload) || ! isset($payload['notification_uuid']) || ! is_string($payload['notification_uuid'])) {
            // структурно некорректный payload — тоже невосстановимо
            $this->deadLetter($message, 'missing_notification_uuid');

            return;
        }

        try {
            $this->processor->execute($payload['notification_uuid']);

            $message->ack();
        } catch (Throwable) {
            // транзиентная ошибка (БД/брокер) → requeue для повторной обработки
            $message->nack(requeue: true);
        }
    }

    /**
     * Переложить неразбираемое сообщение в dead-exchange (fanout → dead-очередь)
     * и подтвердить оригинал, чтобы оно не зацикливалось в рабочей очереди.
     */
    private function deadLetter(AMQPMessage $message, string $reason): void
    {
        $dead = new AMQPMessage($message->getBody(), [
            'content_type' => 'application/json',
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            'headers' => new AMQPTable([
                'x-death-reason' => $reason,
                'x-origin-queue' => $this->queue,
            ]),
        ]);

        $this->channel?->basic_publish($dead, $this->deadExchange);

        $message->ack();
    }
}
