<?php

namespace Integration\Exceptions;

use Exception;

final class UnknownCommissionTypeException extends Exception
{
    public static function create(string $commissionType): self
    {
        return new self("Unknown commission type: {$commissionType}");
    }
}
