<?php

namespace AffiliatePortal\Dashboard\Tests\Feature;

use AffiliatePortal\Affiliate;
use App\Models\User;
use App\Models\Workspace;
use Commission\CommissionEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use MerchantPortal\PromoCodeManagement\PromoCode;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workspace = Workspace::factory()->create();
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
            'amount' => 500,
            'currency' => 'MKD',
        ]);

        Sanctum::actingAs($affiliateUser);

        $response = $this->getJson('/api/affiliate/reports/summary');

        $response->assertStatus(200)
            ->assertJsonPath('total_owed_by_currency.MKD', 500)
            ->assertJsonPath('active_codes.0', 'ACTIVE10');
    }
}
