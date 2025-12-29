<?php

declare(strict_types=1);

namespace App\Shared;

enum Currency: string
{
    case MKD = 'MKD';
    case USD = 'USD';
    case EUR = 'EUR';

    public function code(): string
    {
        return $this->value;
    }

    public function symbol(): string
    {
        return match ($this) {
            self::MKD => 'ден',
            self::USD => '$',
            self::EUR => '€',
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::MKD => 'Macedonian Denar',
            self::USD => 'US Dollar',
            self::EUR => 'Euro',
        };
    }

    public function decimalPlaces(): int
    {
        return match ($this) {
            self::MKD => 2,
            self::USD => 2,
            self::EUR => 2,
        };
    }

    public function minorUnitsPerMajorUnit(): int
    {
        return match ($this) {
            self::MKD => 100,
            self::USD => 100,
            self::EUR => 100,
        };
    }
}
