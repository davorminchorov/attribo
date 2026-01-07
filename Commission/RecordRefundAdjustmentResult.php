<?php

namespace Commission;

final readonly class RecordRefundAdjustmentResult
{
    public function __construct(
        public ?CommissionEntryState $adjustment
    ) {}
}
