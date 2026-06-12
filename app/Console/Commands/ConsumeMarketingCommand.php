<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Infrastructure\Messaging\Consumers\MarketingConsumer;
use Illuminate\Console\Command;

final class ConsumeMarketingCommand extends Command
{
    protected $signature = 'consume:marketing';

    protected $description = 'Обработка маркетинговой очереди уведомлений';

    public function handle(MarketingConsumer $consumer): int
    {
        if (extension_loaded('pcntl')) {
            $this->trap([SIGTERM, SIGINT], function () use ($consumer): void {
                $this->info('Shutting down marketing consumer…');
                $consumer->stop();
            });
        }

        $this->info('Marketing consumer started.');
        $consumer->consume();
        $this->info('Marketing consumer stopped.');

        return self::SUCCESS;
    }
}
