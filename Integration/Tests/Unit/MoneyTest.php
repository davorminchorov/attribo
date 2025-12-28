<?php

namespace Integration\Tests\Unit;

use App\Integration\Exceptions\NegativeMoneyException;
use Integration\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_creates_money_from_denars(): void
    {
        $money = Money::fromDenars(1000);

        $this->assertEquals(1000, $money->toDenars());
    }

    public function test_it_throws_exception_for_negative_amount(): void
    {
        $this->expectException(NegativeMoneyException::class);
        $this->expectExceptionMessage('Money cannot be negative');

        Money::fromDenars(-100);
    }

    public function test_it_adds_money_correctly(): void
    {
        $a = Money::fromDenars(100);
        $b = Money::fromDenars(50);

        $result = $a->add($b);

        $this->assertEquals(150, $result->toDenars());
    }

    public function test_it_subtracts_money_correctly(): void
    {
        $a = Money::fromDenars(100);
        $b = Money::fromDenars(30);

        $result = $a->subtract($b);

        $this->assertEquals(70, $result->toDenars());
    }

    public function test_it_multiplies_money_by_factor(): void
    {
        $money = Money::fromDenars(100);

        $result = $money->multiply(2.5);

        $this->assertEquals(250, $result->toDenars());
    }

    public function test_it_rounds_multiplication_result(): void
    {
        $money = Money::fromDenars(100);

        $result = $money->multiply(1.556);

        $this->assertEquals(156, $result->toDenars());
    }

    public function test_it_calculates_percentage(): void
    {
        $money = Money::fromDenars(1000);

        $result = $money->percentage(15);

        $this->assertEquals(150, $result->toDenars());
    }

    public function test_it_checks_equality(): void
    {
        $a = Money::fromDenars(100);
        $b = Money::fromDenars(100);
        $c = Money::fromDenars(200);

        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
    }

    public function test_it_compares_amounts(): void
    {
        $small = Money::fromDenars(50);
        $large = Money::fromDenars(100);

        $this->assertTrue($large->isGreaterThan($small));
        $this->assertFalse($small->isGreaterThan($large));
        $this->assertFalse($small->isGreaterThan($small));
    }

    public function test_it_is_immutable(): void
    {
        $original = Money::fromDenars(100);
        $modified = $original->add(Money::fromDenars(50));

        $this->assertEquals(100, $original->toDenars());
        $this->assertEquals(150, $modified->toDenars());
    }

    public function test_it_accepts_zero_amount(): void
    {
        $money = Money::fromDenars(0);

        $this->assertEquals(0, $money->toDenars());
    }
}
