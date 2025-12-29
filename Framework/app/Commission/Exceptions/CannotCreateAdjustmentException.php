<?php

namespace App\Commission\Exceptions;

use Exception;

final class CannotCreateAdjustmentException extends Exception
{
    public static function fromNonEarningEntry(string $entryType): self
    {
        return new self("Can only create refund adjustments from earning entries. Current entry type: {$entryType}");
    }
}
