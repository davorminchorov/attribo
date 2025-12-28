<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\CommissionEntry;
use App\Models\Order;
use App\Models\OrderAttribution;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Milestone6Test extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $merchantUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        $this->merchantUser = User::factory()->create([
            'workspace_id' => $this->workspace->id,
            'role' => 'merchant_owner',
        ]);
    }

    public function test_merchant_summary_report(): void
    {
        Sanctum::actingAs($this->merchantUser);

        $affiliate = Affiliate::factory()->create(['workspace_id' => $this->workspace->id]);
        $promoCode = PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'SAVE10',
        ]);

        // Attributed Order
        $order1 = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_denars' => 1000,
            'attribution_status' => 'attributed',
        ]);
        OrderAttribution::create([
            'order_id' => $order1->id,
            'affiliate_id' => $affiliate->id,
            'promo_code_id' => $promoCode->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => now(),
        ]);
        CommissionEntry::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order1->id,
            'amount_denars' => 100,
        ]);

        // Another Attributed Order
        $order2 = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_denars' => 2000,
            'attribution_status' => 'attributed',
        ]);
        OrderAttribution::create([
            'order_id' => $order2->id,
            'affiliate_id' => $affiliate->id,
            'promo_code_id' => $promoCode->id,
            'attribution_method' => 'promo_code',
            'attributed_at' => now(),
        ]);
        CommissionEntry::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order2->id,
            'amount_denars' => 200,
        ]);

        $response = $this->getJson('/api/reports/merchant/summary');

        $response->assertStatus(200)
            ->assertJson([
                'revenue' => 3000,
                'commission_owed' => 300,
                'usage_count' => 2,
            ]);
    }

    public function test_merchant_affiliate_metrics_report(): void
    {
        Sanctum::actingAs($this->merchantUser);

        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $this->workspace->id,
            'display_name' => 'John Doe',
        ]);

        $promoCode = PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_denars' => 1000,
            'attribution_status' => 'attributed',
        ]);

        OrderAttribution::create([
            'order_id' => $order->id,
            'affiliate_id' => $affiliate->id,
            'promo_code_id' => $promoCode->id,
            'attribution_method' => 'manual',
            'attributed_at' => now(),
        ]);

        CommissionEntry::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount_denars' => 100,
        ]);

        $response = $this->getJson('/api/reports/merchant/affiliates');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'display_name' => 'John Doe',
                'revenue' => 1000,
                'commission_owed' => 100,
                'usage_count' => 1,
            ]);
    }

    public function test_affiliate_summary_report(): void
    {
        $affiliateUser = User::factory()->create([
            'workspace_id' => $this->workspace->id,
            'role' => 'affiliate',
        ]);
        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $affiliateUser->id,
        ]);

        PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'ACTIVE10',
            'status' => 'active',
        ]);

        CommissionEntry::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'amount_denars' => 500,
        ]);

        Sanctum::actingAs($affiliateUser);

        $response = $this->getJson('/api/reports/affiliate/summary');

        $response->assertStatus(200)
            ->assertJson([
                'total_owed' => 500,
                'active_codes' => ['ACTIVE10'],
            ]);
    }

    public function test_merchant_export_commissions(): void
    {
        Sanctum::actingAs($this->merchantUser);

        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $this->workspace->id,
            'display_name' => 'John Export',
        ]);

        CommissionEntry::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'amount_denars' => 1234,
        ]);

        $response = $this->get('/api/reports/merchant/export-commissions');

        $response->assertStatus(200);
        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-type'));
        $this->assertStringContainsString('John Export', $response->streamedContent());
        $this->assertStringContainsString('1234', $response->streamedContent());
    }
}
