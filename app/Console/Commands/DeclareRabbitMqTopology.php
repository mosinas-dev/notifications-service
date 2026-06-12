<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Infrastructure\Messaging\ExchangeTopology;
use Illuminate\Console\Command;

final class DeclareRabbitMqTopology extends Command
{
    protected $signature = 'rabbitmq:declare';

    protected $description = 'Объявить exchanges и очереди RabbitMQ (TTL+DLX)';

    /**
     * @param \App\Infrastructure\Messaging\ExchangeTopology $topology
     *
     * @return int
     * @throws \Exception
     */
    public function handle(ExchangeTopology $topology): int
    {
        $topology->declare();

        $this->info('RabbitMQ topology declared');

        return self::SUCCESS;
    }
}
