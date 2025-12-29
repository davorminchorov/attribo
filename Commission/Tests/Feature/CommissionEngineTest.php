<?php

namespace Commission\Tests\Feature;

use App\Models\Workspace;
use Commission\CommissionEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\Order;
use MerchantPortal\Affiliate;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\PromoCodeManagement\PromoCode;
use Tests\TestCase;

class CommissionEngineTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private string $secretKey;

    private Affiliate $affiliate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workspace = Workspace::factory()->create();
        $this->workspace->rotateSecretKey();
        $this->secretKey = $this->workspace->secret_key;

        $this->affiliate = Affiliate::factory()->create([
            'workspace_id' => $this->workspace->id,
        ]);
    }

    public function test_it_attributes_order_and_creates_commission_entry_with_percent_net(): void
    {
        // 1. Setup Promo Code and Contract
        PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $this->affiliate->id,
            'code' => 'AFFILIATE10',
            'status' => 'active',
        ]);

        AffiliateContract::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $this->affiliate->id,
            'commission_type' => 'percent_net',
            'config' => ['percent' => 10],
            'status' => 'active',
            'starts_at' => now()->subDay(),
        ]);

        // 2. Send Order Payload
        $payload = [
            'external_id' => 'order_m4_1',
            'event_id' => 'evt_m4_1',
            'status' => 'paid',
            'promo_code' => 'AFFILIATE10',
            'subtotal' => 1000,
            'discount' => 100,
            'tax' => 180,
            'shipping' => 50,
            'total' => 1130, // 1000 - 100 + 180 + 50
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        // Net denars = subtotal - discount - tax - shipping = 1000 - 100 - 180 - 50 = 670
        // Commission = 670 * 10 / 100 = 67

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders', $payload);

        $response->assertStatus(201);

        // 3. Verify Attribution
        $this->assertDatabaseHas('orders', [
            'external_id' => 'order_m4_1',
            'attribution_status' => 'attributed',
        ]);

        $order = Order::where('external_id', 'order_m4_1')->first();
        $this->assertDatabaseHas('order_attributions', [
            'order_id' => $order->id,
            'affiliate_id' => $this->affiliate->id,
        ]);

        // 4. Verify Commission Entry
        $this->assertDatabaseHas('commission_entries', [
            'order_id' => $order->id,
            'affiliate_id' => $this->affiliate->id,
            'amount' => 67,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);
    }

    public function test_it_attributes_order_and_creates_commission_entry_with_fixed_per_order(): void
    {
        // 1. Setup Promo Code and Contract
        PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $this->affiliate->id,
            'code' => 'FIXED50',
            'status' => 'active',
        ]);

        AffiliateContract::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $this->affiliate->id,
            'commission_type' => 'fixed_per_order',
            'config' => ['fixed_amount' => 50, 'currency' => 'MKD'],
            'status' => 'active',
            'starts_at' => now()->subDay(),
        ]);

        // 2. Send Order Payload
        $payload = [
            'external_id' => 'order_m4_2',
            'event_id' => 'evt_m4_2',
            'status' => 'paid',
            'promo_code' => 'FIXED50',
            'subtotal' => 1000,
            'discount' => 0,
            'tax' => 180,
            'shipping' => 50,
            'total' => 1230,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders', $payload);

        $response->assertStatus(201);

        // 3. Verify Commission Entry
        $order = Order::where('external_id', 'order_m4_2')->first();
        $this->assertDatabaseHas('commission_entries', [
            'order_id' => $order->id,
            'amount' => 50,
            'currency' => 'MKD',
            'type' => 'earning',
        ]);
    }

    public function test_it_creates_negative_adjustment_on_refund(): void
    {
        // 1. Setup Attributed Order with Earning
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_amount' => 1000,
            'currency' => 'MKD',
            'attribution_status' => 'attributed',
        ]);

        CommissionEntry::factory()->create([
            'workspace_id' => $this->workspace->id,
            'order_id' => $order->id,
            'affiliate_id' => $this->affiliate->id,
            'amount' => 100,
            'currency' => 'MKD',
            'type' => 'earning',
            'external_event_id' => 'evt_earning_1',
        ]);

        // 2. Send Refund Payload (50% refund)
        $payload = [
            'event_id' => 'evt_m4_ref_1',
            'amount' => 500,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        // Expected adjustment = - (100 * 500 / 1000) = -50

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds", $payload);

        $response->assertStatus(200);

        // 3. Verify Adjustment Entry
        $this->assertDatabaseHas('commission_entries', [
            'order_id' => $order->id,
            'amount' => -50,
            'currency' => 'MKD',
            'type' => 'adjustment',
            'reason' => 'refund',
        ]);

        $this->assertEquals('partially_refunded', $order->fresh()->status);
    }

    public function test_it_marks_order_needs_review_if_no_active_contract_found(): void
    {
        // Setup Promo Code but NO contract
        PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $this->affiliate->id,
            'code' => 'NOCONTRACT',
            'status' => 'active',
        ]);

        $payload = [
            'external_id' => 'order_m4_3',
            'event_id' => 'evt_m4_3',
            'status' => 'paid',
            'promo_code' => 'NOCONTRACT',
            'subtotal' => 1000,
            'discount' => 0,
            'tax' => 0,
            'shipping' => 0,
            'total' => 1000,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('orders', [
            'external_id' => 'order_m4_3',
            'needs_review' => true,
        ]);
    }
}
