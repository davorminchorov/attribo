<?php

namespace Commission;

use InvalidArgumentException;

final readonly class CommissionRate
{
    private function __construct(
        private CommissionType $type,
        private ?float $percentage,
        private ?int $fixedDenars
    ) {
        if ($type === CommissionType::PercentNet && ($percentage === null || $percentage < 0 || $percentage > 100)) {
            throw new InvalidArgumentException('Invalid percentage');
        }

        if ($type === CommissionType::FixedPerOrder && ($fixedDenars === null || $fixedDenars < 0)) {
            throw new InvalidArgumentException('Invalid fixed amount');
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
