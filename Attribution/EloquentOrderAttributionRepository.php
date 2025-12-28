<?php

namespace Attribution;

final readonly class EloquentOrderAttributionRepository implements OrderAttributionRepositoryInterface
{
    public function findById(int $id): OrderAttribution
    {
        return OrderAttribution::findOrFail($id);
    }
}
