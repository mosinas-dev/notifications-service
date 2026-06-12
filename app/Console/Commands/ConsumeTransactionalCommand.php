<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Infrastructure\Messaging\Consumers\TransactionalConsumer;
use Illuminate\Console\Command;

final class ConsumeTransactionalCommand extends Command
{
    protected $signature = 'consume:transactional';

    protected $description = 'Обработка транзакционной очереди уведомлений';

    public function handle(TransactionalConsumer $consumer): int
    {
        if (extension_loaded('pcntl')) {
            $this->trap([SIGTERM, SIGINT], function () use ($consumer): void {
                $this->info('Shutting down transactional consumer…');
                $consumer->stop();
            });
        }

        $this->info('Transactional consumer started.');
        $consumer->consume();
        $this->info('Transactional consumer stopped.');

        return self::SUCCESS;
    }
}
