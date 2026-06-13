<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Consumer\ProcessNotification;
use App\Domain\Messaging\MessagePublisher;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Provider\ProviderRegistry;
use App\Domain\Support\TransactionManager;
use App\Infrastructure\Messaging\AmqpConnectionConfig;
use App\Infrastructure\Messaging\AmqpConnectionFactory;
use App\Infrastructure\Messaging\Consumers\MarketingConsumer;
use App\Infrastructure\Messaging\Consumers\TransactionalConsumer;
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
            confirmTimeout: (float) config('rabbitmq.publish_confirm_timeout'),
        ));

        $this->app->bind(ProcessNotification::class, fn (): ProcessNotification => new ProcessNotification(
            $this->app->make(NotificationRepository::class),
            $this->app->make(ProviderRegistry::class),
            $this->app->make(MessagePublisher::class),
            $this->app->make(TransactionManager::class),
            maxAttempts: (int) config('rabbitmq.max_attempts'),
        ));

        $this->app->bind(TransactionalConsumer::class, fn (): TransactionalConsumer => new TransactionalConsumer(
            $this->app->make(AmqpConnectionFactory::class),
            $this->app->make(ProcessNotification::class),
            queue: (string) config('rabbitmq.queues.transactional'),
            prefetch: (int) config('rabbitmq.prefetch_transactional'),
            deadExchange: (string) config('rabbitmq.exchanges.dead'),
        ));

        $this->app->bind(MarketingConsumer::class, fn (): MarketingConsumer => new MarketingConsumer(
            $this->app->make(AmqpConnectionFactory::class),
            $this->app->make(ProcessNotification::class),
            queue: (string) config('rabbitmq.queues.marketing'),
            prefetch: (int) config('rabbitmq.prefetch_marketing'),
            deadExchange: (string) config('rabbitmq.exchanges.dead'),
        ));
    }
}
