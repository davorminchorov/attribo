<?php

namespace Commission;

readonly class RecordCommissionResult
{
    public function __construct(
        public ?CommissionEntry $commission,
        public bool $wasRecorded
    ) {}
}
