<?php

namespace Tests\Helpers;

use Attribution\OrderAttribution;
use Attribution\OrderAttributionRepositoryInterface;

final class FakeOrderAttributionRepository implements OrderAttributionRepositoryInterface
{
    /** @var array<int, OrderAttribution> */
    private array $attributions = [];

    public function findById(int $id): OrderAttribution
    {
        if (! isset($this->attributions[$id])) {
            throw new \RuntimeException("OrderAttribution with ID {$id} not found");
        }

        return $this->attributions[$id];
    }

    public function add(OrderAttribution $attribution): void
    {
        if ($attribution->id === null) {
            throw new \RuntimeException('OrderAttribution must have an ID');
        }

        $this->attributions[$attribution->id] = $attribution;
    }

    public function clear(): void
    {
        $this->attributions = [];
    }
}
