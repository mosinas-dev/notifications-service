<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Domain\Notification\Priority;
use PhpAmqpLib\Wire\AMQPTable;

/**
 * Декларация топологии RabbitMQ
 *
 *   work exchange (direct)
 *     - routing key = priority (transactional, marketing)
 *
 *   retry exchange (direct)
 *     - {priority}.{level} → retry-очередь с x-message-ttl = backoff[level]
 *        по истечении TTL DLX возвращает сообщение в work exchange с key = priority
 *
 *   dead exchange (fanout) → dead-очередь - на случай, если что-то пошло не так, для ручной обработки и отладки
 */
final readonly class ExchangeTopology
{
    /**
     * @param \App\Infrastructure\Messaging\AmqpConnectionFactory $factory
     * @param string                                              $workExchange
     * @param string                                              $retryExchange
     * @param string                                              $deadExchange
     * @param array                                               $queues
     * @param list<int>                                           $backoffMs
     */
    public function __construct(
        private AmqpConnectionFactory $factory,
        private string $workExchange,
        private string $retryExchange,
        private string $deadExchange,
        private array $queues,
        private array $backoffMs,
    ) {}


    /**
     * @return void
     * @throws \Exception
     */
    public function declare(): void
    {
        $channel = $this->factory->connection()->channel();

        $channel->exchange_declare($this->workExchange, 'direct', false, true, false);
        $channel->exchange_declare($this->retryExchange, 'direct', false, true, false);
        $channel->exchange_declare($this->deadExchange, 'fanout', false, true, false);

        $channel->queue_declare($this->queues['dead'], false, true, false, false);
        $channel->queue_bind($this->queues['dead'], $this->deadExchange);

        foreach (Priority::cases() as $priority) {
            $routingKey = $priority->value;
            $workQueue = $this->queues[$routingKey];

            $channel->queue_declare($workQueue, false, true, false, false);
            $channel->queue_bind($workQueue, $this->workExchange, $routingKey);

            // retry очереди
            foreach ($this->backoffMs as $level => $ttlMs) {
                $retryQueue = sprintf('%s.%s.%d', $this->retryExchange, $routingKey, $level);

                $args = new AMQPTable([
                    'x-message-ttl' => $ttlMs,
                    'x-dead-letter-exchange' => $this->workExchange,
                    'x-dead-letter-routing-key' => $routingKey,
                ]);

                $channel->queue_declare($retryQueue, false, true, false, false, false, $args);
                $channel->queue_bind($retryQueue, $this->retryExchange, sprintf('%s.%d', $routingKey, $level));
            }
        }

        $channel->close();
    }
}
