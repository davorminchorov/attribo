<?php

declare(strict_types=1);

namespace App\Commission\Exceptions;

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

    public static function forRefundAdjustment(Currency $earning, Currency $refund): self
    {
        return new self(
            "Cannot create refund adjustment with mismatched currencies. " .
            "Original earning currency: {$earning->code()}, Refund currency: {$refund->code()}"
        );
    }
}
