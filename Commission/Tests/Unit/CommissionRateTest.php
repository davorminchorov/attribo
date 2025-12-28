<?php

namespace Commission\Tests\Unit;

use App\Commission\Exceptions\InvalidCommissionPercentageException;
use App\Commission\Exceptions\InvalidFixedCommissionAmountException;
use Commission\CommissionRate;
use Commission\Money;
use PHPUnit\Framework\TestCase;

class CommissionRateTest extends TestCase
{
    public function test_it_creates_percentage_rate(): void
    {
        $rate = CommissionRate::percentage(15.0);

        $basis = Money::fromDenars(1000);
        $commission = $rate->calculate($basis);

        $this->assertEquals(150, $commission->toDenars());
    }

    public function test_it_creates_fixed_rate(): void
    {
        $rate = CommissionRate::fixed(500);

        $basis = Money::fromDenars(1000);
        $commission = $rate->calculate($basis);

        $this->assertEquals(500, $commission->toDenars());
    }

    public function test_percentage_rate_calculates_correctly_with_different_amounts(): void
    {
        $rate = CommissionRate::percentage(10.0);

        $this->assertEquals(100, $rate->calculate(Money::fromDenars(1000))->toDenars());
        $this->assertEquals(250, $rate->calculate(Money::fromDenars(2500))->toDenars());
        $this->assertEquals(10, $rate->calculate(Money::fromDenars(100))->toDenars());
    }

    public function test_fixed_rate_returns_same_amount_regardless_of_basis(): void
    {
        $rate = CommissionRate::fixed(300);

        $this->assertEquals(300, $rate->calculate(Money::fromDenars(1000))->toDenars());
        $this->assertEquals(300, $rate->calculate(Money::fromDenars(5000))->toDenars());
        $this->assertEquals(300, $rate->calculate(Money::fromDenars(100))->toDenars());
    }

    public function test_it_throws_exception_for_invalid_percentage(): void
    {
        $this->expectException(InvalidCommissionPercentageException::class);
        $this->expectExceptionMessage('Commission percentage must be between 0 and 100');

        CommissionRate::percentage(-5.0);
    }

    public function test_it_throws_exception_for_percentage_over_100(): void
    {
        $this->expectException(InvalidCommissionPercentageException::class);
        $this->expectExceptionMessage('Commission percentage must be between 0 and 100');

        CommissionRate::percentage(150.0);
    }

    public function test_it_throws_exception_for_negative_fixed_amount(): void
    {
        $this->expectException(InvalidFixedCommissionAmountException::class);
        $this->expectExceptionMessage('Fixed commission amount cannot be negative');

        CommissionRate::fixed(-100);
    }

    public function test_it_handles_zero_percentage(): void
    {
        $rate = CommissionRate::percentage(0.0);

        $commission = $rate->calculate(Money::fromDenars(1000));

        $this->assertEquals(0, $commission->toDenars());
    }

    public function test_it_handles_fractional_percentages(): void
    {
        $rate = CommissionRate::percentage(12.5);

        $commission = $rate->calculate(Money::fromDenars(1000));

        $this->assertEquals(125, $commission->toDenars());
    }

    public function test_it_handles_zero_fixed_amount(): void
    {
        $rate = CommissionRate::fixed(0);

        $commission = $rate->calculate(Money::fromDenars(1000));

        $this->assertEquals(0, $commission->toDenars());
    }
}
