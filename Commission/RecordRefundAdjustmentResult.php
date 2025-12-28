<?php

namespace Commission;

readonly class RecordRefundAdjustmentResult
{
    public function __construct(
        public ?CommissionEntry $adjustment
    ) {}
}
