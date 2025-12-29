<?php

namespace MerchantPortal\UnattributedOrdersQueue\Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MerchantPortal\Affiliate;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\Order;
use MerchantPortal\PromoCodeManagement\PromoCode;
use Tests\TestCase;

class UnattributedOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected Workspace $workspace;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        $this->user = User::factory()->create([
            'workspace_id' => $this->workspace->id,
            'role' => 'merchant_staff',
        ]);
    }

    public function test_can_list_unattributed_orders(): void
    {
        Order::factory()->count(3)->create([
            'workspace_id' => $this->workspace->id,
            'attribution_status' => 'unattributed',
        ]);

        Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'attribution_status' => 'attributed',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/merchant/ops/unattributed-orders');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_manually_resolve_attribution(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'attribution_status' => 'unattributed',
            'subtotal_amount' => 1000,
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $affiliate = Affiliate::factory()->create(['workspace_id' => $this->workspace->id]);
        $promoCode = PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
        ]);

        AffiliateContract::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'commission_type' => 'fixed_per_order',
            'config' => ['fixed_amount' => 100, 'currency' => 'MKD'],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/merchant/ops/orders/{$order->id}/resolve-attribution", [
                'affiliate_id' => $affiliate->id,
                'promo_code_id' => $promoCode->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Order attributed successfully.');

        $this->assertDatabaseHas('order_attributions', [
            'order_id' => $order->id,
            'affiliate_id' => $affiliate->id,
            'promo_code_id' => $promoCode->id,
            'attribution_method' => 'manual',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'attribution_status' => 'attributed',
        ]);

        $this->assertDatabaseHas('commission_entries', [
            'order_id' => $order->id,
            'affiliate_id' => $affiliate->id,
            'amount' => 100,
            'currency' => 'MKD',
        ]);
    }
}
