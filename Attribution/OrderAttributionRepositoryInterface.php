<?php

namespace Attribution;

interface OrderAttributionRepositoryInterface
{
    public function findById(int $id): OrderAttribution;
}
