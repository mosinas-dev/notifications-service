<?php

namespace App\Providers;

use App\Domain\Notification\NotificationRepository;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\Support\TransactionManager;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Infrastructure\Persistence\Repositories\EloquentNotificationRepository;
use App\Infrastructure\Persistence\Repositories\EloquentOutboxRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const array BINDINGS = [
        NotificationRepository::class => EloquentNotificationRepository::class,
        OutboxRepository::class => EloquentOutboxRepository::class,
        TransactionManager::class => EloquentTransactionManager::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach (self::BINDINGS as $port => $adapter) {
            $this->app->bind($port, $adapter);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
