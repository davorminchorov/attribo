<?php

namespace Integration\Tests\Unit;

use App\Models\Workspace;
use Attribution\AttributionMethod;
use Attribution\Events\OrderAttributed;
use Commission\Events\CommissionRecorded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\AttributionStatus;
use Integration\Events\OrderIngested;
use Integration\Events\OrderMarkedForReview;
use Integration\Events\OrderRefunded;
use Integration\Money;
use Integration\Order;
use Integration\OrderStatus;
use Integration\OrderTotals;
use MerchantPortal\Affiliate;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\PromoCodeManagement\PromoCode;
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
            'subtotal_denars' => 1000,
            'discount_denars' => 100,
            'tax_denars' => 180,
            'shipping_denars' => 50,
            'total_denars' => 1130,
        ]);

        $totals = $order->getTotals();

        $this->assertInstanceOf(OrderTotals::class, $totals);
        $this->assertEquals(1000, $totals->subtotal->toDenars());
        $this->assertEquals(100, $totals->discount->toDenars());
        $this->assertEquals(180, $totals->tax->toDenars());
        $this->assertEquals(50, $totals->shipping->toDenars());
        $this->assertEquals(1130, $totals->total->toDenars());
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
            'total_denars' => 1000,
            'status' => OrderStatus::Paid->value,
        ]);

        $refundAmount = Money::fromDenars(1000);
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
        $this->assertEquals(1000, $events[0]->refundAmount->toDenars());
        $this->assertEquals(OrderStatus::Refunded->value, $events[0]->newStatus);
    }

    public function test_it_processes_partial_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_denars' => 1000,
            'status' => OrderStatus::Paid->value,
        ]);

        $refundAmount = Money::fromDenars(500);
        $order->refund($refundAmount);

        $this->assertEquals(OrderStatus::PartiallyRefunded->value, $order->status);

        $events = $order->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderRefunded::class, $events[0]);
        $this->assertEquals(500, $events[0]->refundAmount->toDenars());
    }

    public function test_it_treats_refund_greater_than_total_as_full_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_denars' => 1000,
            'status' => OrderStatus::Paid->value,
        ]);

        $refundAmount = Money::fromDenars(1500);
        $order->refund($refundAmount);

        $this->assertEquals(OrderStatus::Refunded->value, $order->status);
    }

    public function test_it_ingests_new_order(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 1130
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
        $this->assertEquals(1000, $order->subtotal_denars);
        $this->assertEquals(100, $order->discount_denars);
        $this->assertEquals(180, $order->tax_denars);
        $this->assertEquals(50, $order->shipping_denars);
        $this->assertEquals(1130, $order->total_denars);
        $this->assertEquals(AttributionStatus::Unattributed->value, $order->attribution_status);

        $events = $order->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderIngested::class, $events[0]);
        $this->assertEquals('SAVE10', $events[0]->promoCode);
    }

    public function test_it_does_not_emit_event_for_order_without_promo_code(): void
    {
        $totals = OrderTotals::fromRaw(
            subtotalDenars: 1000,
            discountDenars: 0,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 1230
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
            subtotalDenars: 1000,
            discountDenars: 100,
            taxDenars: 180,
            shippingDenars: 50,
            totalDenars: 2000 // Wrong!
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
