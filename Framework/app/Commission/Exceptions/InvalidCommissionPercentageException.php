<?php

namespace App\Commission\Exceptions;

use Exception;

final class InvalidCommissionPercentageException extends Exception
{
    public static function create(float $percentage): self
    {
        return new self("Commission percentage must be between 0 and 100. Received: {$percentage}");
    }
}
