<?php

declare(strict_types=1);

namespace App\Providers;

use App\Infrastructure\Providers\MockProviderSettings;
use App\Infrastructure\Providers\ProviderFactory;
use Illuminate\Support\ServiceProvider;

final class DeliveryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MockProviderSettings::class, static function (): MockProviderSettings {
            /** @var array<string, mixed> $cfg */
            $cfg = config('providers.mock');

            return new MockProviderSettings(
                failureRate: (float) $cfg['failure_rate'],
                minDelayMs: (int) $cfg['min_delay_ms'],
                maxDelayMs: (int) $cfg['max_delay_ms'],
            );
        });

        $this->app->singleton(ProviderFactory::class, function (): ProviderFactory {
            /** @var array<string, class-string> $channels */
            $channels = config('providers.channels');

            $map = [];
            foreach ($channels as $channelValue => $class) {
                $map[$channelValue] = $this->app->make($class);
            }

            return new ProviderFactory($map);
        });
    }
}
