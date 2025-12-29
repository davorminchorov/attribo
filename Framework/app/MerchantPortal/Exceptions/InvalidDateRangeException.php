<?php

namespace App\MerchantPortal\Exceptions;

use Carbon\Carbon;
use Exception;

final class InvalidDateRangeException extends Exception
{
    public static function startMustBeBeforeEnd(Carbon $start, Carbon $end): self
    {
        return new self("Start date must be before end date. Start: {$start->toDateString()}, End: {$end->toDateString()}");
    }
}
