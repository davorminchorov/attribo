<?php

namespace Integration\Tests\Unit;

use App\Models\Workspace;
use App\Shared\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\AttributionStatus;
use Integration\Events\OrderIngested;
use Integration\Events\OrderMarkedForReview;
use Integration\Events\OrderRefunded;
use Integration\Money;
use Integration\Order;
use Integration\OrderStatus;
use Integration\OrderTotals;
use Tests\TestCase;

class OrderAggregateTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workspace = Workspace::factory()->create();
    }

    public function test_it_gets_totals_as_value_object(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'subtotal_amount' => 1000,
            'discount_amount' => 100,
            'tax_amount' => 180,
            'shipping_amount' => 50,
            'total_amount' => 1130,
            'currency' => 'MKD',
        ]);

        $totals = $order->getTotals();

        $this->assertInstanceOf(OrderTotals::class, $totals);
        $this->assertEquals(1000, $totals->subtotal->toMinorUnits());
        $this->assertEquals(100, $totals->discount->toMinorUnits());
        $this->assertEquals(180, $totals->tax->toMinorUnits());
        $this->assertEquals(50, $totals->shipping->toMinorUnits());
        $this->assertEquals(1130, $totals->total->toMinorUnits());
    }

    public function test_it_can_be_attributed_when_unattributed_with_promo_code(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'attribution_status' => AttributionStatus::Unattributed->value,
            'promo_code_text' => 'SAVE10',
        ]);

        $this->assertTrue($order->canBeAttributed());
    }

    public function test_it_cannot_be_attributed_when_already_attributed(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'attribution_status' => AttributionStatus::Attributed->value,
            'promo_code_text' => 'SAVE10',
        ]);

        $this->assertFalse($order->canBeAttributed());
    }

    public function test_it_cannot_be_attributed_without_promo_code(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'attribution_status' => AttributionStatus::Unattributed->value,
            'promo_code_text' => null,
        ]);

        $this->assertFalse($order->canBeAttributed());
    }

    public function test_it_marks_order_as_needs_review(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'needs_review' => false,
        ]);

        $order->markAsNeedsReview('no_contract');

        $this->assertTrue($order->needs_review);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'needs_review' => true,
        ]);

        $events = $order->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderMarkedForReview::class, $events[0]);
        $this->assertEquals('no_contract', $events[0]->reason);
    }

    public function test_it_processes_full_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
            'status' => OrderStatus::Paid->value,
        ]);

        $refundAmount = Money::fromMinorUnits(1000, Currency::MKD);
        $order->refund($refundAmount);

        $this->assertEquals(OrderStatus::Refunded->value, $order->status);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Refunded->value,
        ]);

        $events = $order->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderRefunded::class, $events[0]);
        $this->assertEquals($order->id, $events[0]->orderId);
        $this->assertEquals(1000, $events[0]->refundAmount->toMinorUnits());
        $this->assertEquals(OrderStatus::Refunded->value, $events[0]->newStatus);
    }

    public function test_it_processes_partial_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
            'status' => OrderStatus::Paid->value,
        ]);

        $refundAmount = Money::fromMinorUnits(500, Currency::MKD);
        $order->refund($refundAmount);

        $this->assertEquals(OrderStatus::PartiallyRefunded->value, $order->status);

        $events = $order->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderRefunded::class, $events[0]);
        $this->assertEquals(500, $events[0]->refundAmount->toMinorUnits());
    }

    public function test_it_treats_refund_greater_than_total_as_full_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
            'status' => OrderStatus::Paid->value,
        ]);

        $refundAmount = Money::fromMinorUnits(1500, Currency::MKD);
        $order->refund($refundAmount);

        $this->assertEquals(OrderStatus::Refunded->value, $order->status);
    }

    public function test_it_ingests_new_order(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 1130,
            currency: Currency::MKD
        );

        $order = new Order([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_123',
        ]);

        $order->ingest(
            totals: $totals,
            externalEventId: 'evt_1',
            status: OrderStatus::Paid,
            promoCode: 'SAVE10',
            occurredAt: now()
        );

        $this->assertEquals('evt_1', $order->external_event_id);
        $this->assertEquals(OrderStatus::Paid->value, $order->status);
        $this->assertEquals('SAVE10', $order->promo_code_text);
        $this->assertEquals(1000, $order->subtotal_amount);
        $this->assertEquals(100, $order->discount_amount);
        $this->assertEquals(180, $order->tax_amount);
        $this->assertEquals(50, $order->shipping_amount);
        $this->assertEquals(1130, $order->total_amount);
        $this->assertEquals(AttributionStatus::Unattributed->value, $order->attribution_status);

        $events = $order->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderIngested::class, $events[0]);
        $this->assertEquals('SAVE10', $events[0]->promoCode);
    }

    public function test_it_does_not_emit_event_for_order_without_promo_code(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 0,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 1230,
            currency: Currency::MKD
        );

        $order = new Order([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_123',
        ]);

        $order->ingest(
            totals: $totals,
            externalEventId: 'evt_1',
            status: OrderStatus::Paid,
            promoCode: null,
            occurredAt: now()
        );

        $events = $order->releaseEvents();
        $this->assertEmpty($events);
    }

    public function test_it_marks_order_for_review_on_totals_mismatch(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalAmount: 1000,
            discountAmount: 100,
            taxAmount: 180,
            shippingAmount: 50,
            totalAmount: 2000, // Wrong!
            currency: Currency::MKD
        );

        $order = new Order([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_123',
        ]);

        $order->ingest(
            totals: $totals,
            externalEventId: 'evt_1',
            status: OrderStatus::Paid,
            promoCode: 'SAVE10',
            occurredAt: now()
        );

        $this->assertTrue($order->needs_review);
    }

    public function test_it_releases_events_and_clears_them(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'needs_review' => false,
        ]);

        $order->markAsNeedsReview('test');

        $events = $order->releaseEvents();
        $this->assertCount(1, $events);

        // Second release should return empty array
        $events = $order->releaseEvents();
        $this->assertEmpty($events);
    }
}
