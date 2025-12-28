<?php

namespace MerchantPortal;

use App\MerchantPortal\Exceptions\InvalidDateRangeException;
use Carbon\Carbon;

final readonly class DateRange
{
    public function __construct(
        public Carbon $startsAt,
        public ?Carbon $endsAt = null
    ) {
        if ($endsAt && $startsAt->isAfter($endsAt)) {
            throw InvalidDateRangeException::startMustBeBeforeEnd($startsAt, $endsAt);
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
