<?php

declare(strict_types=1);

namespace App\MerchantPortal\Exceptions;

use App\Shared\Currency;
use Exception;

final class CurrencyMismatchException extends Exception
{
    public static function forArithmetic(Currency $left, Currency $right): self
    {
        return new self(
            "Cannot perform arithmetic operations on different currencies. " .
            "Left: {$left->code()}, Right: {$right->code()}"
        );
    }
}
