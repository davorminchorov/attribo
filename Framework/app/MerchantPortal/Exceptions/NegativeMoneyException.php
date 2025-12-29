<?php

namespace App\MerchantPortal\Exceptions;

use Exception;

final class NegativeMoneyException extends Exception
{
    public static function create(int $denars): self
    {
        return new self("Money cannot be negative. Received: {$denars} denars");
    }
}
