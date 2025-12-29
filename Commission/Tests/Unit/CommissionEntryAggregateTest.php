<?php

namespace Commission\Tests\Unit;

use App\Commission\Exceptions\CannotCreateAdjustmentException;
use App\Models\Workspace;
use App\Shared\Currency;
use Commission\CommissionEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\Order;
use MerchantPortal\Affiliate;
use Tests\TestCase;

class CommissionEntryAggregateTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_refund_adjustment_from_earning_entry(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $earning = CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
            'external_event_id' => 'evt_earning_1',
        ]);

        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 500,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );

        $this->assertEquals('adjustment', $adjustment->type);
        $this->assertEquals('refund', $adjustment->reason);
        $this->assertEquals(-50, $adjustment->amount); // 50% refund = -50 commission
        $this->assertEquals($workspace->id, $adjustment->workspace_id);
        $this->assertEquals($affiliate->id, $adjustment->affiliate_id);
        $this->assertEquals($order->id, $adjustment->order_id);
        $this->assertEquals('evt_refund_1', $adjustment->external_event_id);
        $this->assertArrayHasKey('refunded_amount', $adjustment->rule_snapshot);
        $this->assertEquals(500, $adjustment->rule_snapshot['refunded_amount']);
        $this->assertEquals(0.5, $adjustment->rule_snapshot['refund_ratio']);
        $this->assertEquals($earning->id, $adjustment->rule_snapshot['original_earning_id']);
    }

    public function test_it_calculates_correct_adjustment_for_full_refund(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $earning = CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);

        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 1000,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );

        $this->assertEquals(-100, $adjustment->amount); // Full refund = -100 commission
        $this->assertEquals(1.0, $adjustment->rule_snapshot['refund_ratio']);
    }

    public function test_it_calculates_correct_adjustment_for_partial_refund(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $earning = CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 120,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);

        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 250,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );

        $this->assertEquals(-30, $adjustment->amount); // 25% refund = -30 commission
        $this->assertEquals(0.25, $adjustment->rule_snapshot['refund_ratio']);
    }

    public function test_it_rounds_adjustment_amount_correctly(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $earning = CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);

        // 33.3% refund should round correctly
        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 333,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );

        $this->assertEquals(-33, $adjustment->amount); // Rounded from -33.3
    }

    public function test_it_throws_exception_when_creating_adjustment_from_non_earning_entry(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $adjustment = CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => -50,
            'currency' => 'MKD',
            'type' => 'adjustment',
        ]);

        $this->expectException(CannotCreateAdjustmentException::class);
        $this->expectExceptionMessage('Can only create refund adjustments from earning entries');

        $adjustment->createRefundAdjustment(
            refundedAmount: 500,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );
    }

    public function test_it_handles_zero_order_total_gracefully(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 0,
            'currency' => 'MKD',
        ]);

        $earning = CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);

        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 100,
            orderTotalAmount: 0,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );

        $this->assertEquals(0, $adjustment->amount); // Zero total = zero adjustment
        $this->assertEquals(0, $adjustment->rule_snapshot['refund_ratio']);
    }

    public function test_it_caps_refund_ratio_at_100_percent(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $earning = CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);

        // Refund more than order total (edge case)
        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 1500,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );

        $this->assertEquals(-100, $adjustment->amount); // Capped at 100%
        $this->assertEquals(1.0, $adjustment->rule_snapshot['refund_ratio']);
    }

    public function test_it_releases_events(): void
    {
        $entry = new CommissionEntry;

        // Initially no events
        $this->assertEmpty($entry->releaseEvents());

        // After releasing, events should be cleared
        $this->assertEmpty($entry->releaseEvents());
    }
}
