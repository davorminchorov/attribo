<?php

namespace AffiliatePortal\MyCodes\Tests\Feature;

use AffiliatePortal\Affiliate;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use MerchantPortal\PromoCodeManagement\PromoCode;
use Tests\TestCase;

class MyPromoCodesTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workspace = Workspace::factory()->create();
    }

    public function test_affiliate_can_view_their_promo_codes(): void
    {
        $affiliateUser = User::factory()->create([
            'workspace_id' => $this->workspace->id,
            'role' => 'affiliate',
        ]);
        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $affiliateUser->id,
        ]);

        PromoCode::factory()->count(3)->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
        ]);

        // Another affiliate's code - shouldn't see this
        $otherAffiliate = Affiliate::factory()->create(['workspace_id' => $this->workspace->id]);
        PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $otherAffiliate->id,
        ]);

        Sanctum::actingAs($affiliateUser);

        $response = $this->getJson('/api/affiliate/my-codes');

        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }
}
