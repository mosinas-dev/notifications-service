<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\Notification\Channel;
use App\Domain\Provider\Provider;
use App\Domain\Provider\ProviderRegistry;
use InvalidArgumentException;

/**
 * Резолвит провайдера доставки по каналу (реализация порта ProviderRegistry).
 */
final readonly class ProviderFactory implements ProviderRegistry
{
    /**
     * @param  array<string, Provider>  $providers
     */
    public function __construct(
        private array $providers,
    ) {}

    public function for(Channel $channel): Provider
    {
        return $this->providers[$channel->value]
            ?? throw new InvalidArgumentException("No provider registered for channel \"{$channel->value}\".");
    }
}
