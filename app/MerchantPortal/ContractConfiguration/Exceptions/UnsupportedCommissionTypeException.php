<?php

namespace App\MerchantPortal\ContractConfiguration\Exceptions;

use Exception;

final class UnsupportedCommissionTypeException extends Exception
{
    public static function create(string $commissionType): self
    {
        return new self("Unsupported commission type: {$commissionType}");
    }
}
