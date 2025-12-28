<?php

namespace MerchantPortal\NeedsReviewQueue;

use App\Models\Order;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantPortalNeedsReviewTest extends TestCase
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
