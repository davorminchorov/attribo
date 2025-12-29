<?php

namespace Commission\Tests\Unit;

use App\Commission\Exceptions\InvalidCommissionPercentageException;
use App\Commission\Exceptions\InvalidFixedCommissionAmountException;
use App\Shared\Currency;
use Commission\CommissionRate;
use Commission\Money;
use PHPUnit\Framework\TestCase;

class CommissionRateTest extends TestCase
{
    public function test_it_creates_percentage_rate(): void
    {
        $rate = CommissionRate::percentage(15.0);

        $basis = Money::fromMinorUnits(1000, Currency::MKD);
        $commission = $rate->calculate($basis);

        $this->assertEquals(150, $commission->toMinorUnits());
    }

    public function test_it_creates_fixed_rate(): void
    {
        $rate = CommissionRate::fixed(500, Currency::MKD);

        $basis = Money::fromMinorUnits(1000, Currency::MKD);
        $commission = $rate->calculate($basis);

        $this->assertEquals(500, $commission->toMinorUnits());
    }

    public function test_percentage_rate_calculates_correctly_with_different_amounts(): void
    {
        $rate = CommissionRate::percentage(10.0);

        $this->assertEquals(100, $rate->calculate(Money::fromMinorUnits(1000, Currency::MKD))->toMinorUnits());
        $this->assertEquals(250, $rate->calculate(Money::fromMinorUnits(2500, Currency::MKD))->toMinorUnits());
        $this->assertEquals(10, $rate->calculate(Money::fromMinorUnits(100, Currency::MKD))->toMinorUnits());
    }

    public function test_fixed_rate_returns_same_amount_regardless_of_basis(): void
    {
        $rate = CommissionRate::fixed(300, Currency::MKD);

        $this->assertEquals(300, $rate->calculate(Money::fromMinorUnits(1000, Currency::MKD))->toMinorUnits());
        $this->assertEquals(300, $rate->calculate(Money::fromMinorUnits(5000, Currency::MKD))->toMinorUnits());
        $this->assertEquals(300, $rate->calculate(Money::fromMinorUnits(100, Currency::MKD))->toMinorUnits());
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

        CommissionRate::fixed(-100, Currency::MKD);
    }

    public function test_it_handles_zero_percentage(): void
    {
        $rate = CommissionRate::percentage(0.0);

        $commission = $rate->calculate(Money::fromMinorUnits(1000, Currency::MKD));

        $this->assertEquals(0, $commission->toMinorUnits());
    }

    public function test_it_handles_fractional_percentages(): void
    {
        $rate = CommissionRate::percentage(12.5);

        $commission = $rate->calculate(Money::fromMinorUnits(1000, Currency::MKD));

        $this->assertEquals(125, $commission->toMinorUnits());
    }

    public function test_it_handles_zero_fixed_amount(): void
    {
        $rate = CommissionRate::fixed(0, Currency::MKD);

        $commission = $rate->calculate(Money::fromMinorUnits(1000, Currency::MKD));

        $this->assertEquals(0, $commission->toMinorUnits());
    }

    public function test_fixed_rate_supports_multiple_currencies(): void
    {
        $mkdRate = CommissionRate::fixed(500, Currency::MKD);
        $usdRate = CommissionRate::fixed(500, Currency::USD);
        $eurRate = CommissionRate::fixed(500, Currency::EUR);

        $mkdBasis = Money::fromMinorUnits(1000, Currency::MKD);
        $usdBasis = Money::fromMinorUnits(1000, Currency::USD);
        $eurBasis = Money::fromMinorUnits(1000, Currency::EUR);

        $this->assertEquals(Currency::MKD, $mkdRate->calculate($mkdBasis)->currency());
        $this->assertEquals(Currency::USD, $usdRate->calculate($usdBasis)->currency());
        $this->assertEquals(Currency::EUR, $eurRate->calculate($eurBasis)->currency());
    }
}
