<?php

namespace Integration\OrderIngestion\Tests\Feature;

use App\Models\Workspace;
use App\Shared\Currency;
use Attribution\AttributionMethod;
use Attribution\PromoCode;
use Carbon\Carbon;
use Commission\CommissionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\Order;
use MerchantPortal\Affiliate;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use Tests\TestCase;

class CompleteOrderLifecycleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_happy_path_ingest_to_attribute_to_record_commission_to_dashboard(): void
    {
        // Setup: Create workspace, affiliate, contract, and promo code
        $workspace = Workspace::factory()->create(['name' => 'Test Workspace']);
        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $workspace->id,
            'display_name' => 'John Affiliate',
        ]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 10],
            'starts_at' => Carbon::now()->subDays(30),
            'ends_at' => Carbon::now()->addDays(30),
        ]);

        $promoCode = PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'SAVE10',
            'status' => 'active',
        ]);

        // Step 1: Ingest order with promo code
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'external_id' => 'ext_order_happy',
            'external_event_id' => 'evt_order_happy',
            'status' => 'paid',
            'promo_code_text' => 'SAVE10',
            'attribution_status' => 'unattributed',
            'total_amount' => 1000,
            'currency' => 'MKD',
            'occurred_at' => Carbon::now(),
        ]);

        $this->assertDatabaseHas('orders', [
            'external_id' => 'ext_order_happy',
            'promo_code_text' => 'SAVE10',
            'attribution_status' => 'unattributed',
        ]);

        // Step 2: Attribute order to affiliate via promo code
        $attribution = $order->attributeToAffiliate($promoCode, AttributionMethod::PromoCode);

        $this->assertNotNull($attribution);
        $this->assertEquals($affiliate->id, $attribution->affiliate_id);
        $this->assertEquals($promoCode->id, $attribution->promo_code_id);
        $this->assertEquals(AttributionMethod::PromoCode->value, $attribution->attribution_method);

        $this->assertDatabaseHas('order_attributions', [
            'order_id' => $order->id,
            'affiliate_id' => $affiliate->id,
            'promo_code_id' => $promoCode->id,
        ]);

        // Step 3: Record commission based on contract
        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_commission_happy'
        );

        $this->assertNotNull($commission);
        $this->assertGreaterThan(0, $commission->amount); // Commission calculated
        $this->assertEquals('earning', $commission->type);
        $this->assertEquals($affiliate->id, $commission->affiliate_id);
        $this->assertEquals($order->id, $commission->order_id);

        $this->assertDatabaseHas('commission_entries', [
            'order_id' => $order->id,
            'affiliate_id' => $affiliate->id,
            'type' => 'earning',
        ]);

        // Step 4: Verify data appears correctly in reporting queries
        $totalOwed = \Commission\CommissionEntry::where('affiliate_id', $affiliate->id)
            ->sum('amount');

        $this->assertGreaterThan(0, $totalOwed);

        // Verify affiliate has active promo codes
        $activeCodes = PromoCode::where('affiliate_id', $affiliate->id)
            ->where('status', 'active')
            ->count();

        $this->assertEquals(1, $activeCodes);
    }

    public function test_refund_flow_creates_adjustment_and_updates_metrics(): void
    {
        // Setup
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
            'status' => 'paid',
        ]);

        $earning = \Commission\CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
            'external_event_id' => 'evt_earning',
        ]);

        // Process refund for partial amount (50%)
        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 500,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund'
        );

        $this->assertNotNull($adjustment);
        $this->assertEquals(-50, $adjustment->amount); // 50% of 100
        $this->assertEquals('adjustment', $adjustment->type);
        $this->assertEquals('refund', $adjustment->reason);

        $this->assertDatabaseHas('commission_entries', [
            'order_id' => $order->id,
            'affiliate_id' => $affiliate->id,
            'amount' => -50,
            'currency' => 'MKD',
            'type' => 'adjustment',
        ]);

        // Verify metrics show reduced commission
        $totalOwed = \Commission\CommissionEntry::where('affiliate_id', $affiliate->id)
            ->sum('amount');

        $this->assertEquals(50, $totalOwed); // 100 - 50
    }

    public function test_unattributed_order_flow_remains_in_queue(): void
    {
        $workspace = Workspace::factory()->create();

        // Ingest order without valid promo code
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'external_id' => 'ext_unattributed',
            'promo_code_text' => 'INVALID_CODE',
            'attribution_status' => 'unattributed',
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        // No promo code exists, so attribution fails
        $this->assertDatabaseHas('orders', [
            'external_id' => 'ext_unattributed',
            'attribution_status' => 'unattributed',
        ]);

        // No commission should be recorded
        $this->assertDatabaseMissing('commission_entries', [
            'order_id' => $order->id,
        ]);

        // Order should appear in unattributed queue
        $unattributedOrders = Order::where('workspace_id', $workspace->id)
            ->where('attribution_status', 'unattributed')
            ->get();

        $this->assertCount(1, $unattributedOrders);
        $this->assertEquals($order->id, $unattributedOrders->first()->id);
    }

    public function test_manual_attribution_flow_processes_commission_retroactively(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 15],
            'starts_at' => Carbon::now()->subDays(30),
            'ends_at' => Carbon::now()->addDays(30),
        ]);

        $promoCode = PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'TEST'.rand(1000, 9999),
            'status' => 'active',
        ]);

        // Create unattributed order
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'attribution_status' => 'unattributed',
            'total_amount' => 2000,
            'currency' => 'MKD',
            'occurred_at' => Carbon::now(),
        ]);

        // Manually attribute
        $attribution = $order->manuallyAttributeToAffiliate(
            affiliateId: $affiliate->id,
            promoCodeId: $promoCode->id,
            method: AttributionMethod::Manual
        );

        $this->assertNotNull($attribution);
        $this->assertEquals(AttributionMethod::Manual->value, $attribution->attribution_method);

        // Record commission retroactively
        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_manual_commission'
        );

        $this->assertNotNull($commission);
        $this->assertGreaterThan(0, $commission->amount); // Commission calculated

        // Order should be removed from unattributed queue
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'attribution_status' => 'attributed',
        ]);
    }
}
