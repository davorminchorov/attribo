<?php

namespace MerchantPortal;

use Carbon\Carbon;
use InvalidArgumentException;

final readonly class DateRange
{
    public function __construct(
        public Carbon $startsAt,
        public ?Carbon $endsAt = null
    ) {
        if ($endsAt && $startsAt->isAfter($endsAt)) {
            throw new InvalidArgumentException('Start date must be before end date');
        }
    }

    public function contains(Carbon $date): bool
    {
        if ($date->isBefore($this->startsAt)) {
            return false;
        }

        if (! $this->endsAt instanceof Carbon) {
            return true;
        }

        return $date->isBefore($this->endsAt) || $date->equalTo($this->endsAt);
    }

    public function isActive(?Carbon $at = null): bool
    {
        return $this->contains($at ?? now());
    }
}
