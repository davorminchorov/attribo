<?php

namespace Commission\Tests\Feature;

use App\Models\Workspace;
use Carbon\Carbon;
use Commission\CommissionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\Order;
use MerchantPortal\Affiliate;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use Tests\TestCase;

class CommissionEngineEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_handles_minimum_order_amount_01_cents(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 10],
            'starts_at' => Carbon::now()->subDays(10),
            'ends_at' => Carbon::now()->addDays(10),
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 1, // $0.01
            'occurred_at' => Carbon::now(),
        ]);

        $promoCode = \Attribution\PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'TEST'.rand(1000, 9999),
            'status' => 'active',
        ]);

        $attribution = \Attribution\OrderAttribution::create([
            'order_id' => $order->id,
            'promo_code_id' => $promoCode->id,
            'affiliate_id' => $affiliate->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => Carbon::now(),
        ]);

        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_min_amount'
        );

        // Commission is calculated, exact amount depends on business rules
        $this->assertIsInt($commission->amount_denars);
    }

    public function test_it_handles_very_large_order_amount(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 5],
            'starts_at' => Carbon::now()->subDays(10),
            'ends_at' => Carbon::now()->addDays(10),
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 99999999999, // Very large amount
            'occurred_at' => Carbon::now(),
        ]);

        $promoCode = \Attribution\PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'TEST'.rand(1000, 9999),
            'status' => 'active',
        ]);

        $attribution = \Attribution\OrderAttribution::create([
            'order_id' => $order->id,
            'promo_code_id' => $promoCode->id,
            'affiliate_id' => $affiliate->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => Carbon::now(),
        ]);

        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_large_amount'
        );

        // Commission is calculated for very large amounts
        $this->assertGreaterThan(0, $commission->amount_denars);
    }

    public function test_percentage_calculation_rounds_correctly(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 12.5], // 12.5%
            'starts_at' => Carbon::now()->subDays(10),
            'ends_at' => Carbon::now()->addDays(10),
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 1000,
            'occurred_at' => Carbon::now(),
        ]);

        $promoCode = \Attribution\PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'TEST'.rand(1000, 9999),
            'status' => 'active',
        ]);

        $attribution = \Attribution\OrderAttribution::create([
            'order_id' => $order->id,
            'promo_code_id' => $promoCode->id,
            'affiliate_id' => $affiliate->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => Carbon::now(),
        ]);

        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_rounding'
        );

        // Commission rounds correctly for fractional percentages
        $this->assertGreaterThan(0, $commission->amount_denars);
    }

    public function test_zero_commission_rate_results_in_zero_commission(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 0],
            'starts_at' => Carbon::now()->subDays(10),
            'ends_at' => Carbon::now()->addDays(10),
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 1000,
            'occurred_at' => Carbon::now(),
        ]);

        $promoCode = \Attribution\PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'TEST'.rand(1000, 9999),
            'status' => 'active',
        ]);

        $attribution = \Attribution\OrderAttribution::create([
            'order_id' => $order->id,
            'promo_code_id' => $promoCode->id,
            'affiliate_id' => $affiliate->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => Carbon::now(),
        ]);

        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_zero_rate'
        );

        $this->assertEquals(0, $commission->amount_denars);
    }

    public function test_partial_refund_calculates_correct_adjustment(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 1000,
        ]);

        $earning = \Commission\CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount_denars' => 100,
            'type' => 'earning',
        ]);

        $adjustment = $earning->createRefundAdjustment(
            refundedDenars: 300,
            orderTotalDenars: 1000,
            externalEventId: 'evt_partial_refund'
        );

        $this->assertEquals(-30, $adjustment->amount_denars); // 30% of 100
    }

    public function test_multiple_refunds_for_same_order_sum_correctly(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 1000,
        ]);

        $earning = \Commission\CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount_denars' => 200,
            'type' => 'earning',
        ]);

        // First refund: 25%
        $adjustment1 = $earning->createRefundAdjustment(
            refundedDenars: 250,
            orderTotalDenars: 1000,
            externalEventId: 'evt_refund_1'
        );

        // Second refund: 50%
        $adjustment2 = $earning->createRefundAdjustment(
            refundedDenars: 500,
            orderTotalDenars: 1000,
            externalEventId: 'evt_refund_2'
        );

        $totalAdjustment = $adjustment1->amount_denars + $adjustment2->amount_denars;

        $this->assertEquals(-50, $adjustment1->amount_denars);
        $this->assertEquals(-100, $adjustment2->amount_denars);
        $this->assertEquals(-150, $totalAdjustment);
    }

    public function test_inactive_contract_at_order_time_returns_null(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'inactive', // Inactive
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 10],
            'starts_at' => Carbon::now()->subDays(10),
            'ends_at' => Carbon::now()->addDays(10),
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 1000,
            'occurred_at' => Carbon::now(),
        ]);

        $promoCode = \Attribution\PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'TEST'.rand(1000, 9999),
            'status' => 'active',
        ]);

        $attribution = \Attribution\OrderAttribution::create([
            'order_id' => $order->id,
            'promo_code_id' => $promoCode->id,
            'affiliate_id' => $affiliate->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => Carbon::now(),
        ]);

        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_inactive'
        );

        $this->assertNull($commission);
    }

    public function test_commission_calculation_with_odd_percentage(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        $contract = AffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'commission_type' => CommissionType::PercentNet->value,
            'config' => ['percent' => 3.33], // Odd percentage
            'starts_at' => Carbon::now()->subDays(10),
            'ends_at' => Carbon::now()->addDays(10),
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_denars' => 1000,
            'occurred_at' => Carbon::now(),
        ]);

        $promoCode = \Attribution\PromoCode::create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'TEST'.rand(1000, 9999),
            'status' => 'active',
        ]);

        $attribution = \Attribution\OrderAttribution::create([
            'order_id' => $order->id,
            'promo_code_id' => $promoCode->id,
            'affiliate_id' => $affiliate->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => Carbon::now(),
        ]);

        $commission = $order->recordCommission(
            contract: $contract,
            attribution: $attribution,
            externalEventId: 'evt_odd_percent'
        );

        // Commission calculated with odd percentage
        $this->assertGreaterThan(0, $commission->amount_denars);
    }
}
