<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Messaging\MessagePublisher;
use App\Infrastructure\Messaging\AmqpConnectionConfig;
use App\Infrastructure\Messaging\AmqpConnectionFactory;
use App\Infrastructure\Messaging\ExchangeTopology;
use App\Infrastructure\Messaging\RabbitMQPublisher;
use Illuminate\Support\ServiceProvider;

final class MessagingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AmqpConnectionFactory::class, function (): AmqpConnectionFactory {
            /** @var array<string, mixed> $cfg */
            $cfg = config('rabbitmq.connection');

            return new AmqpConnectionFactory(new AmqpConnectionConfig(
                host: (string) $cfg['host'],
                port: (int) $cfg['port'],
                user: (string) $cfg['user'],
                password: (string) $cfg['password'],
                vhost: (string) $cfg['vhost'],
                heartbeat: (int) $cfg['heartbeat'],
                connectionTimeout: (float) $cfg['connection_timeout'],
                readWriteTimeout: (float) $cfg['read_write_timeout'],
            ));
        });

        $this->app->singleton(ExchangeTopology::class, fn (): ExchangeTopology => new ExchangeTopology(
            $this->app->make(AmqpConnectionFactory::class),
            workExchange: (string) config('rabbitmq.exchanges.work'),
            retryExchange: (string) config('rabbitmq.exchanges.retry'),
            deadExchange: (string) config('rabbitmq.exchanges.dead'),
            queues: config('rabbitmq.queues'),
            backoffMs: config('rabbitmq.backoff_ms'),
        ));

        $this->app->bind(MessagePublisher::class, fn (): RabbitMQPublisher => new RabbitMQPublisher(
            $this->app->make(AmqpConnectionFactory::class),
            workExchange: (string) config('rabbitmq.exchanges.work'),
            retryExchange: (string) config('rabbitmq.exchanges.retry'),
            backoffLevels: count((array) config('rabbitmq.backoff_ms')),
        ));
    }
}
