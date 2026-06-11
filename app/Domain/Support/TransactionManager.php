<?php

declare(strict_types=1);

namespace App\Domain\Support;

/**
 * Интерфейс транзакционной границы
 */
interface TransactionManager
{
    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    public function run(callable $work): mixed;
}
