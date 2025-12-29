<?php

declare(strict_types=1);

namespace Commission;

use App\Commission\Exceptions\InvalidCommissionPercentageException;
use App\Commission\Exceptions\InvalidFixedCommissionAmountException;
use App\Shared\Currency;

final readonly class CommissionRate
{
    private function __construct(
        private CommissionType $type,
        private ?float $percentage,
        private ?int $fixedAmount,
        private ?Currency $fixedCurrency
    ) {
        if ($type === CommissionType::PercentNet && ($percentage === null || $percentage < 0 || $percentage > 100)) {
            throw InvalidCommissionPercentageException::create($percentage ?? 0);
        }

        if ($type === CommissionType::FixedPerOrder && ($fixedAmount === null || $fixedAmount < 0 || $fixedCurrency === null)) {
            throw InvalidFixedCommissionAmountException::create($fixedAmount ?? 0);
        }
    }

    public static function percentage(float $percent): self
    {
        return new self(CommissionType::PercentNet, $percent, null, null);
    }

    public static function fixed(int $amount, Currency $currency): self
    {
        return new self(CommissionType::FixedPerOrder, null, $amount, $currency);
    }

    public function calculate(Money $basis): Money
    {
        return match ($this->type) {
            CommissionType::PercentNet => $basis->percentage($this->percentage),
            CommissionType::FixedPerOrder => Money::fromMinorUnits($this->fixedAmount, $this->fixedCurrency),
        };
    }
}
