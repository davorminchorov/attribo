<?php

declare(strict_types=1);

namespace App\Integration\Exceptions;

use App\Shared\Currency;
use Exception;

final class MixedCurrencyException extends Exception
{
    public static function inOrderTotals(array $currencies): self
    {
        $currencyList = implode(', ', array_map(
            fn ($k, $v) => "$k: {$v->code()}",
            array_keys($currencies),
            $currencies
        ));

        return new self(
            "All amounts in OrderTotals must have the same currency. Found: {$currencyList}"
        );
    }
}
