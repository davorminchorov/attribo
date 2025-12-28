<?php

namespace App\Commission\Exceptions;

use Exception;

final class InvalidFixedCommissionAmountException extends Exception
{
    public static function create(int $amountInDenars): self
    {
        return new self("Fixed commission amount cannot be negative. Received: {$amountInDenars} denars");
    }
}
