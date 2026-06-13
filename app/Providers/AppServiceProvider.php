<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Idempotency\IdempotencyStore;
use App\Domain\Notification\NotificationRepository;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\RateLimiting\RateLimiter;
use App\Domain\RateLimiting\RecipientRateLimit;
use App\Domain\Support\TransactionManager;
use App\Infrastructure\Idempotency\RedisIdempotencyStore;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Infrastructure\Persistence\Repositories\EloquentNotificationRepository;
use App\Infrastructure\Persistence\Repositories\EloquentOutboxRepository;
use App\Infrastructure\RateLimiting\RedisRateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter as IngressLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const array BINDINGS = [
        NotificationRepository::class => EloquentNotificationRepository::class,
        OutboxRepository::class => EloquentOutboxRepository::class,
        TransactionManager::class => EloquentTransactionManager::class,
        IdempotencyStore::class => RedisIdempotencyStore::class,
        RateLimiter::class => RedisRateLimiter::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach (self::BINDINGS as $port => $adapter) {
            $this->app->bind($port, $adapter);
        }

        $this->app->bind(RecipientRateLimit::class, fn (): RecipientRateLimit => new RecipientRateLimit(
            maxPerWindow: (int) config('ratelimit.recipient.max'),
            windowSeconds: (int) config('ratelimit.recipient.window'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        IngressLimiter::for('bulk', fn (Request $request): Limit => Limit::perMinute(
            (int) config('ratelimit.ingress.max'),
        )->by($request->ip() ?? 'global'));
    }
}
