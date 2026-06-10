<?php

declare(strict_types=1);

namespace App\Domain\Notification;

/**
 * Приоритет рассылки.
 *
 * Значение enum используется как routing key в work exchange и как ключ
 * в config('rabbitmq.queues') — благодаря этому маппинг «приоритет → очередь»
 * не требует отдельной таблицы соответствий.
 */
enum Priority: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';

    /**
     * Имя work-очереди для данного приоритета.
     */
    public function queue(): string
    {
        return (string) config("rabbitmq.queues.{$this->value}");
    }
}