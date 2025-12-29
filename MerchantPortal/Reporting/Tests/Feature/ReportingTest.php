<?php

namespace MerchantPortal\Reporting\Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use Attribution\OrderAttribution;
use Commission\CommissionEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use MerchantPortal\Affiliate;
use MerchantPortal\Order;
use MerchantPortal\PromoCodeManagement\PromoCode;
use Tests\TestCase;

class ReportingTest extends TestCase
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
            'total_amount' => 1000,
            'currency' => 'MKD',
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
            'amount' => 100,
            'currency' => 'MKD',
        ]);

        // Another Attributed Order
        $order2 = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'total_amount' => 2000,
            'currency' => 'MKD',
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
            'amount' => 200,
            'currency' => 'MKD',
        ]);

        $response = $this->getJson('/api/merchant/reports/summary');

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
            'total_amount' => 1000,
            'currency' => 'MKD',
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
            'amount' => 100,
            'currency' => 'MKD',
        ]);

        $response = $this->getJson('/api/merchant/reports/affiliates');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'display_name' => 'John Doe',
                'revenue' => 1000,
                'commission_owed' => 100,
                'usage_count' => 1,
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
            'amount' => 1234,
            'currency' => 'MKD',
        ]);

        $response = $this->get('/api/merchant/reports/export-commissions');

        $response->assertStatus(200);
        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-type'));
        $this->assertStringContainsString('John Export', $response->streamedContent());
        $this->assertStringContainsString('1234', $response->streamedContent());
    }
}
