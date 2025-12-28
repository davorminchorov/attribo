<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateContract;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsTest extends TestCase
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
            ->getJson('/api/ops/unattributed-orders');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_manually_resolve_attribution(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'attribution_status' => 'unattributed',
            'subtotal_denars' => 1000,
            'total_denars' => 1000,
        ]);

        $affiliate = Affiliate::factory()->create(['workspace_id' => $this->workspace->id]);
        $promoCode = PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
        ]);

        AffiliateContract::factory()->create([
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'commission_type' => 'fixed_per_order',
            'config' => ['fixed_denars' => 100],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/ops/orders/{$order->id}/resolve-attribution", [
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
            'amount_denars' => 100,
        ]);
    }

    public function test_can_list_needs_review_orders(): void
    {
        Order::factory()->count(2)->create([
            'workspace_id' => $this->workspace->id,
            'needs_review' => true,
        ]);

        Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'needs_review' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/ops/needs-review-orders');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_resolve_needs_review_flag(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'needs_review' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/ops/orders/{$order->id}/resolve-review", [
                'recalculate_commission' => false,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Order review resolved.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'needs_review' => false,
        ]);
    }
}
