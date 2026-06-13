<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Provider\ProviderRegistry;
use App\Infrastructure\Messaging\AmqpConnectionFactory;
use App\Infrastructure\Messaging\ExchangeTopology;
use App\Infrastructure\Providers\MockProviderSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use PhpAmqpLib\Message\AMQPMessage;
use Tests\TestCase;
use Throwable;

/**
 * База для тестов через реальную инфраструктуру (PG + Redis + RabbitMQ).
 */
abstract class FeatureTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::connection()->flushdb();

        $this->app->make(ExchangeTopology::class)->declare();
        $this->purgeQueues();
    }

    /**
     * Зафиксировать поведение mock-провайдеров (0 — всегда успех, 1 — всегда сбой).
     */
    protected function setProviderFailureRate(float $rate): void
    {
        config([
            'providers.mock.failure_rate' => $rate,
            'providers.mock.min_delay_ms' => 0,
            'providers.mock.max_delay_ms' => 0,
        ]);

        $this->app->forgetInstance(MockProviderSettings::class);
        $this->app->forgetInstance(ProviderRegistry::class);
    }

    protected function popMessage(string $queue): ?AMQPMessage
    {
        $channel = $this->app->make(AmqpConnectionFactory::class)->connection()->channel();
        $message = $channel->basic_get($queue);
        $message?->ack();
        $channel->close();

        return $message;
    }

    protected function queueDepth(string $queue): int
    {
        $channel = $this->app->make(AmqpConnectionFactory::class)->connection()->channel();
        [, $messageCount] = $channel->queue_declare($queue, true); // passive
        $channel->close();

        return $messageCount;
    }

    /**
     * @return void
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    private function purgeQueues(): void
    {
        $channel = $this->app->make(AmqpConnectionFactory::class)->connection()->channel();

        foreach ($this->allQueues() as $queue) {
            try {
                $channel->queue_purge($queue);
            } catch (Throwable) {
                // очередь могла не существовать — игнор
            }
        }

        $channel->close();
    }

    /**
     * @return list<string>
     */
    private function allQueues(): array
    {
        /** @var array{transactional: string, marketing: string, dead: string} $queues */
        $queues = config('rabbitmq.queues');
        $all = [$queues['transactional'], $queues['marketing'], $queues['dead']];

        $retryExchange = (string) config('rabbitmq.exchanges.retry');
        $levels = count((array) config('rabbitmq.backoff_ms'));

        foreach (['transactional', 'marketing'] as $priority) {
            for ($level = 0; $level < $levels; $level++) {
                $all[] = sprintf('%s.%s.%d', $retryExchange, $priority, $level);
            }
        }

        return $all;
    }
}
