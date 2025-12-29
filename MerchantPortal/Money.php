<?php

declare(strict_types=1);

namespace MerchantPortal;

use App\MerchantPortal\Exceptions\CurrencyMismatchException;
use App\MerchantPortal\Exceptions\NegativeMoneyException;
use App\Shared\Currency;

final readonly class Money
{
    public function __construct(
        private int $minorUnits,
        private Currency $currency
    ) {
        if ($minorUnits < 0) {
            throw NegativeMoneyException::create($minorUnits, $currency);
        }
    }

    public static function fromMinorUnits(int $minorUnits, Currency $currency): self
    {
        return new self($minorUnits, $currency);
    }

    public function toMinorUnits(): int
    {
        return $this->minorUnits;
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    public function add(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw CurrencyMismatchException::forArithmetic($this->currency, $other->currency);
        }

        return new self($this->minorUnits + $other->minorUnits, $this->currency);
    }

    public function subtract(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw CurrencyMismatchException::forArithmetic($this->currency, $other->currency);
        }

        return new self($this->minorUnits - $other->minorUnits, $this->currency);
    }

    public function multiply(float $factor): Money
    {
        return new self((int) round($this->minorUnits * $factor), $this->currency);
    }

    public function percentage(float $percent): Money
    {
        return $this->multiply($percent / 100);
    }

    public function equals(Money $other): bool
    {
        if ($this->currency !== $other->currency) {
            throw CurrencyMismatchException::forArithmetic($this->currency, $other->currency);
        }

        return $this->minorUnits === $other->minorUnits;
    }

    public function isGreaterThan(Money $other): bool
    {
        if ($this->currency !== $other->currency) {
            throw CurrencyMismatchException::forArithmetic($this->currency, $other->currency);
        }

        return $this->minorUnits > $other->minorUnits;
    }
}
