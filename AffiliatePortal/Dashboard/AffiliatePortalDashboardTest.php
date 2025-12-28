<?php

namespace AffiliatePortal\Dashboard;

use App\Models\Affiliate;
use App\Models\CommissionEntry;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;
use Tests\TestCase;

class AffiliatePortalDashboardTest extends TestCase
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

        MerchantPortalPromoCode::factory()->create([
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
}
