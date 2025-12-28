<?php

namespace Integration\Tests\Unit;

use Integration\OrderTotals;
use PHPUnit\Framework\TestCase;

class OrderTotalsTest extends TestCase
{
    public function test_it_creates_from_raw_denars(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 1130
        );

        $this->assertEquals(1000, $totals->subtotal->toDenars());
        $this->assertEquals(100, $totals->discount->toDenars());
        $this->assertEquals(180, $totals->tax->toDenars());
        $this->assertEquals(50, $totals->shipping->toDenars());
        $this->assertEquals(1130, $totals->total->toDenars());
    }

    public function test_it_detects_correct_totals(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 1130 // Correct: 1000 - 100 + 180 + 50 = 1130
        );

        $this->assertFalse($totals->needsReview());
    }

    public function test_it_detects_totals_mismatch(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 2000 // Wrong! Should be 1130
        );

        $this->assertTrue($totals->needsReview());
    }

    public function test_it_calculates_net_amount_correctly(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 1130
        );

        // Net = subtotal - discount - tax - shipping = 1000 - 100 - 180 - 50 = 670
        $this->assertEquals(670, $totals->getNetAmount()->toDenars());
    }

    public function test_it_handles_zero_discount(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 0,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 1230
        );

        $this->assertFalse($totals->needsReview());
        // Net = 1000 - 0 - 180 - 50 = 770
        $this->assertEquals(770, $totals->getNetAmount()->toDenars());
    }

    public function test_it_handles_zero_tax_and_shipping(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 0,
            shippingDenars: 0,
            totalDenars: 900
        );

        $this->assertFalse($totals->needsReview());
        $this->assertEquals(900, $totals->getNetAmount()->toDenars());
    }

    public function test_it_is_immutable(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 1130
        );

        $net = $totals->getNetAmount();

        // Original should not be modified
        $this->assertEquals(1000, $totals->subtotal->toDenars());
        $this->assertEquals(670, $net->toDenars());
    }
}
