<?php

namespace AffiliatePortal\OrdersEarnings\Tests\Feature;

use AffiliatePortal\Affiliate;
use AffiliatePortal\Order;
use App\Models\User;
use App\Models\Workspace;
use Commission\CommissionEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrdersEarningsTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workspace = Workspace::factory()->create();
    }

    public function test_affiliate_can_view_earnings(): void
    {
        $affiliateUser = User::factory()->create([
            'workspace_id' => $this->workspace->id,
            'role' => 'affiliate',
        ]);
        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $affiliateUser->id,
        ]);

        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_123',
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        CommissionEntry::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'amount' => 100,
            'currency' => 'MKD',
        ]);

        Sanctum::actingAs($affiliateUser);

        $response = $this->getJson('/api/affiliate/reports/earnings');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.order_external_id', 'order_123')
            ->assertJsonPath('data.0.amount', 100);
    }
}
