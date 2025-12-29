<?php

namespace Tests\Helpers;

use App\Database\TransactionManagerInterface;

final class FakeTransactionManager implements TransactionManagerInterface
{
    private int $transactionCount = 0;

    private bool $shouldThrow = false;

    private ?\Throwable $exceptionToThrow = null;

    public function transaction(callable $callback): mixed
    {
        $this->transactionCount++;

        if ($this->shouldThrow && $this->exceptionToThrow !== null) {
            throw $this->exceptionToThrow;
        }

        return $callback();
    }

    public function getTransactionCount(): int
    {
        return $this->transactionCount;
    }

    public function wasTransactionUsed(): bool
    {
        return $this->transactionCount > 0;
    }

    public function throwOnTransaction(\Throwable $exception): void
    {
        $this->shouldThrow = true;
        $this->exceptionToThrow = $exception;
    }

    public function reset(): void
    {
        $this->transactionCount = 0;
        $this->shouldThrow = false;
        $this->exceptionToThrow = null;
    }
}
