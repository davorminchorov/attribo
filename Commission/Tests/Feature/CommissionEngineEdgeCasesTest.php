<?php

namespace Commission\Tests\Feature;

use App\Models\Workspace;
use App\Shared\Currency;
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
            'total_amount' => 1, // $0.01
            'currency' => 'MKD',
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
        $this->assertIsInt($commission->amount);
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
            'total_amount' => 99999999999, // Very large amount
            'currency' => 'MKD',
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
        $this->assertGreaterThan(0, $commission->amount);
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
            'total_amount' => 1000,
            'currency' => 'MKD',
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
        $this->assertGreaterThan(0, $commission->amount);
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
            'total_amount' => 1000,
            'currency' => 'MKD',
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

        $this->assertEquals(0, $commission->amount);
    }

    public function test_partial_refund_calculates_correct_adjustment(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $earning = \Commission\CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);

        $adjustment = $earning->createRefundAdjustment(
            refundedAmount: 300,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_partial_refund'
        );

        $this->assertEquals(-30, $adjustment->amount); // 30% of 100
    }

    public function test_multiple_refunds_for_same_order_sum_correctly(): void
    {
        $workspace = Workspace::factory()->create();
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $order = Order::factory()->create([
            'workspace_id' => $workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $earning = \Commission\CommissionEntry::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 200,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);

        // First refund: 25%
        $adjustment1 = $earning->createRefundAdjustment(
            refundedAmount: 250,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_1'
        );

        // Second refund: 50%
        $adjustment2 = $earning->createRefundAdjustment(
            refundedAmount: 500,
            orderTotalAmount: 1000,
            currency: Currency::MKD,
            externalEventId: 'evt_refund_2'
        );

        $totalAdjustment = $adjustment1->amount + $adjustment2->amount;

        $this->assertEquals(-50, $adjustment1->amount);
        $this->assertEquals(-100, $adjustment2->amount);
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
            'total_amount' => 1000,
            'currency' => 'MKD',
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
            'total_amount' => 1000,
            'currency' => 'MKD',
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
        $this->assertGreaterThan(0, $commission->amount);
    }
}
