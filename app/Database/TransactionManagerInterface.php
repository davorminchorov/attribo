<?php

namespace App\Database;

interface TransactionManagerInterface
{
    /**
     * Execute the given callback within a database transaction.
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     *
     * @throws \Throwable
     */
    public function transaction(callable $callback): mixed;
}
