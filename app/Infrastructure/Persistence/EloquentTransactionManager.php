<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Support\TransactionManager;
use Illuminate\Support\Facades\DB;

final class EloquentTransactionManager implements TransactionManager
{
    public function run(callable $work): mixed
    {
        return DB::transaction($work);
    }
}
