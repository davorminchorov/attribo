<?php

namespace Integration\Tests\Unit;

use App\Integration\Exceptions\CurrencyMismatchException;
use App\Integration\Exceptions\NegativeMoneyException;
use App\Shared\Currency;
use Integration\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_creates_money_from_minor_units(): void
    {
        $money = Money::fromMinorUnits(1000, Currency::MKD);

        $this->assertEquals(1000, $money->toMinorUnits());
        $this->assertEquals(Currency::MKD, $money->currency());
    }

    public function test_it_throws_exception_for_negative_amount(): void
    {
        $this->expectException(NegativeMoneyException::class);
        $this->expectExceptionMessage('Money cannot be negative');

        Money::fromMinorUnits(-100, Currency::MKD);
    }

    public function test_it_adds_money_correctly(): void
    {
        $a = Money::fromMinorUnits(100, Currency::MKD);
        $b = Money::fromMinorUnits(50, Currency::MKD);

        $result = $a->add($b);

        $this->assertEquals(150, $result->toMinorUnits());
    }

    public function test_it_subtracts_money_correctly(): void
    {
        $a = Money::fromMinorUnits(100, Currency::MKD);
        $b = Money::fromMinorUnits(30, Currency::MKD);

        $result = $a->subtract($b);

        $this->assertEquals(70, $result->toMinorUnits());
    }

    public function test_it_multiplies_money_by_factor(): void
    {
        $money = Money::fromMinorUnits(100, Currency::MKD);

        $result = $money->multiply(2.5);

        $this->assertEquals(250, $result->toMinorUnits());
    }

    public function test_it_rounds_multiplication_result(): void
    {
        $money = Money::fromMinorUnits(100, Currency::MKD);

        $result = $money->multiply(1.556);

        $this->assertEquals(156, $result->toMinorUnits());
    }

    public function test_it_calculates_percentage(): void
    {
        $money = Money::fromMinorUnits(1000, Currency::MKD);

        $result = $money->percentage(15);

        $this->assertEquals(150, $result->toMinorUnits());
    }

    public function test_it_checks_equality(): void
    {
        $a = Money::fromMinorUnits(100, Currency::MKD);
        $b = Money::fromMinorUnits(100, Currency::MKD);
        $c = Money::fromMinorUnits(200, Currency::MKD);

        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
    }

    public function test_it_compares_amounts(): void
    {
        $small = Money::fromMinorUnits(50, Currency::MKD);
        $large = Money::fromMinorUnits(100, Currency::MKD);

        $this->assertTrue($large->isGreaterThan($small));
        $this->assertFalse($small->isGreaterThan($large));
        $this->assertFalse($small->isGreaterThan($small));
    }

    public function test_it_is_immutable(): void
    {
        $original = Money::fromMinorUnits(100, Currency::MKD);
        $modified = $original->add(Money::fromMinorUnits(50, Currency::MKD));

        $this->assertEquals(100, $original->toMinorUnits());
        $this->assertEquals(150, $modified->toMinorUnits());
    }

    public function test_it_accepts_zero_amount(): void
    {
        $money = Money::fromMinorUnits(0, Currency::MKD);

        $this->assertEquals(0, $money->toMinorUnits());
    }

    public function test_it_throws_exception_when_adding_different_currencies(): void
    {
        $this->expectException(CurrencyMismatchException::class);

        $mkd = Money::fromMinorUnits(100, Currency::MKD);
        $usd = Money::fromMinorUnits(100, Currency::USD);

        $mkd->add($usd);
    }

    public function test_it_throws_exception_when_subtracting_different_currencies(): void
    {
        $this->expectException(CurrencyMismatchException::class);

        $mkd = Money::fromMinorUnits(100, Currency::MKD);
        $usd = Money::fromMinorUnits(50, Currency::USD);

        $mkd->subtract($usd);
    }

    public function test_it_throws_exception_when_comparing_different_currencies(): void
    {
        $this->expectException(CurrencyMismatchException::class);

        $mkd = Money::fromMinorUnits(100, Currency::MKD);
        $usd = Money::fromMinorUnits(100, Currency::USD);

        $mkd->equals($usd);
    }

    public function test_it_supports_multiple_currencies(): void
    {
        $mkd = Money::fromMinorUnits(1000, Currency::MKD);
        $usd = Money::fromMinorUnits(1000, Currency::USD);
        $eur = Money::fromMinorUnits(1000, Currency::EUR);

        $this->assertEquals(Currency::MKD, $mkd->currency());
        $this->assertEquals(Currency::USD, $usd->currency());
        $this->assertEquals(Currency::EUR, $eur->currency());
    }
}
