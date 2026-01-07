<?php

namespace Commission;

final readonly class RecordCommissionResult
{
    public function __construct(
        public ?CommissionEntryState $commission,
        public bool $wasRecorded
    ) {}
}
