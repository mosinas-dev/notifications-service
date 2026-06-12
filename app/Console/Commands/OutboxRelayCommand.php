<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Outbox\PublishOutboxBatch;
use Illuminate\Console\Command;

/**
 * Воркер transactional outbox: публикует неопубликованные записи в RabbitMQ.
 * Несколько инстансов безопасны — FOR UPDATE SKIP LOCKED делит работу.
 */
final class OutboxRelayCommand extends Command
{
    protected $signature = 'outbox:relay {--batch=100 : Размер пачки за итерацию} {--sleep=100 : Пауза, мс, когда очередь пуста}';

    protected $description = 'Опубликовать записи из outbox в RabbitMQ';

    private bool $shouldStop = false;

    public function handle(PublishOutboxBatch $publishBatch): int
    {
        if (extension_loaded('pcntl')) {
            $this->trap([SIGTERM, SIGINT], function (): void {
                $this->shouldStop = true;
                $this->info('Shutting down outbox relay…');
            });
        }

        $batchSize = (int) $this->option('batch');
        $sleepMs = (int) $this->option('sleep');

        $this->info('Outbox relay started.');

        while (! $this->shouldStop) {
            $published = $publishBatch->execute($batchSize);

            if ($published < $batchSize) {
                usleep($sleepMs * 1000);
            }
        }

        $this->info('Outbox relay stopped.');

        return self::SUCCESS;
    }
}
