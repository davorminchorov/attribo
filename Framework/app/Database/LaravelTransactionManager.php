<?php

namespace App\Database;

use Illuminate\Database\ConnectionInterface;

final readonly class LaravelTransactionManager implements TransactionManagerInterface
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {}

    public function transaction(callable $callback): mixed
    {
        return $this->connection->transaction($callback);
    }
}
