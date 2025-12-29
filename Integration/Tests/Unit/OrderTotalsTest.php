<?php

namespace Integration\Tests\Unit;

use App\Integration\Exceptions\MixedCurrencyException;
use App\Shared\Currency;
use Integration\OrderTotals;
use PHPUnit\Framework\TestCase;

class OrderTotalsTest extends TestCase
{
    public function test_it_creates_from_raw_amounts(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 1130,
            currency: Currency::MKD
        );

        $this->assertEquals(1000, $totals->subtotal->toMinorUnits());
        $this->assertEquals(100, $totals->discount->toMinorUnits());
        $this->assertEquals(180, $totals->tax->toMinorUnits());
        $this->assertEquals(50, $totals->shipping->toMinorUnits());
        $this->assertEquals(1130, $totals->total->toMinorUnits());
        $this->assertEquals(Currency::MKD, $totals->currency());
    }

    public function test_it_detects_correct_totals(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 1130, // Correct: 1000 - 100 + 180 + 50 = 1130
            currency: Currency::MKD
        );

        $this->assertFalse($totals->needsReview());
    }

    public function test_it_detects_totals_mismatch(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 2000, // Wrong! Should be 1130
            currency: Currency::MKD
        );

        $this->assertTrue($totals->needsReview());
    }

    public function test_it_calculates_net_amount_correctly(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 1130,
            currency: Currency::MKD
        );

        // Net = subtotal - discount - tax - shipping = 1000 - 100 - 180 - 50 = 670
        $this->assertEquals(670, $totals->getNetAmount()->toMinorUnits());
    }

    public function test_it_handles_zero_discount(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 0,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 1230,
            currency: Currency::MKD
        );

        $this->assertFalse($totals->needsReview());
        // Net = 1000 - 0 - 180 - 50 = 770
        $this->assertEquals(770, $totals->getNetAmount()->toMinorUnits());
    }

    public function test_it_handles_zero_tax_and_shipping(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 0,
            shippingAmount: 0,
            totalAmount: 900,
            currency: Currency::MKD
        );

        $this->assertFalse($totals->needsReview());
        $this->assertEquals(900, $totals->getNetAmount()->toMinorUnits());
    }

    public function test_it_is_immutable(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 1130,
            currency: Currency::MKD
        );

        $net = $totals->getNetAmount();

        // Original should not be modified
        $this->assertEquals(1000, $totals->subtotal->toMinorUnits());
        $this->assertEquals(670, $net->toMinorUnits());
    }

    public function test_it_supports_multiple_currencies(): void
    {
        $mkd = OrderTotals::fromRaw(1000, 100, 180, 50, 1130, Currency::MKD);
        $usd = OrderTotals::fromRaw(1000, 100, 180, 50, 1130, Currency::USD);
        $eur = OrderTotals::fromRaw(1000, 100, 180, 50, 1130, Currency::EUR);

        $this->assertEquals(Currency::MKD, $mkd->currency());
        $this->assertEquals(Currency::USD, $usd->currency());
        $this->assertEquals(Currency::EUR, $eur->currency());
    }
}
