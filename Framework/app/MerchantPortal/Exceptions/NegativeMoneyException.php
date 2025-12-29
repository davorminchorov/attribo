<?php

declare(strict_types=1);

namespace App\MerchantPortal\Exceptions;

use App\Shared\Currency;
use Exception;

final class NegativeMoneyException extends Exception
{
    public static function create(int $minorUnits, Currency $currency): self
    {
        return new self(
            "Money cannot be negative. Received: {$minorUnits} {$currency->code()} minor units"
        );
    }
}
