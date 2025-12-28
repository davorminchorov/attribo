<?php

namespace Commission;

use App\Commission\Exceptions\InvalidCommissionPercentageException;
use App\Commission\Exceptions\InvalidFixedCommissionAmountException;

final readonly class CommissionRate
{
    private function __construct(
        private CommissionType $type,
        private ?float $percentage,
        private ?int $fixedDenars
    ) {
        if ($type === CommissionType::PercentNet && ($percentage === null || $percentage < 0 || $percentage > 100)) {
            throw InvalidCommissionPercentageException::create($percentage ?? 0);
        }

        if ($type === CommissionType::FixedPerOrder && ($fixedDenars === null || $fixedDenars < 0)) {
            throw InvalidFixedCommissionAmountException::create($fixedDenars ?? 0);
        }
    }

    public static function percentage(float $percent): self
    {
        return new self(CommissionType::PercentNet, $percent, null);
    }

    public static function fixed(int $denars): self
    {
        return new self(CommissionType::FixedPerOrder, null, $denars);
    }

    public function calculate(Money $basis): Money
    {
        return match ($this->type) {
            CommissionType::PercentNet => $basis->percentage($this->percentage),
            CommissionType::FixedPerOrder => Money::fromDenars($this->fixedDenars),
        };
    }
}
