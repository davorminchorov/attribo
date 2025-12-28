<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Models\Affiliate;
use MerchantPortal\PromoCodeManagement\MerchantPortalCampaign;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantPortalPromoCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_promo_codes_for_workspace(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $campaign = MerchantPortalCampaign::factory()->create(['workspace_id' => $workspace->id]);

        MerchantPortalPromoCode::factory()->count(3)->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'campaign_id' => $campaign->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('promo-codes.index'));

        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }

    public function test_can_create_promo_code(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $campaign = MerchantPortalCampaign::factory()->create(['workspace_id' => $workspace->id]);

        $response = $this->actingAs($user)
            ->postJson(route('promo-codes.store'), [
                'affiliate_id' => $affiliate->id,
                'campaign_id' => $campaign->id,
                'code' => 'SAVE10',
                'status' => 'active',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('promo_codes', [
            'workspace_id' => $workspace->id,
            'code' => 'SAVE10',
        ]);
    }

    public function test_cannot_create_duplicate_promo_code_in_same_workspace(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);
        $campaign = MerchantPortalCampaign::factory()->create(['workspace_id' => $workspace->id]);

        MerchantPortalPromoCode::factory()->create([
            'workspace_id' => $workspace->id,
            'code' => 'DUP123',
            'affiliate_id' => $affiliate->id,
            'campaign_id' => $campaign->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('promo-codes.store'), [
                'affiliate_id' => $affiliate->id,
                'campaign_id' => $campaign->id,
                'code' => 'DUP123',
                'status' => 'active',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['code']);
    }

    public function test_can_create_same_promo_code_in_different_workspaces(): void
    {
        $workspace1 = Workspace::factory()->create();
        $user1 = User::factory()->create(['workspace_id' => $workspace1->id]);
        $affiliate1 = Affiliate::factory()->create(['workspace_id' => $workspace1->id]);
        $campaign1 = MerchantPortalCampaign::factory()->create(['workspace_id' => $workspace1->id]);

        $workspace2 = Workspace::factory()->create();
        $affiliate2 = Affiliate::factory()->create(['workspace_id' => $workspace2->id]);
        $campaign2 = MerchantPortalCampaign::factory()->create(['workspace_id' => $workspace2->id]);

        MerchantPortalPromoCode::factory()->create([
            'workspace_id' => $workspace2->id,
            'code' => 'SAMECODE',
            'affiliate_id' => $affiliate2->id,
            'campaign_id' => $campaign2->id,
        ]);

        $response = $this->actingAs($user1)
            ->postJson(route('promo-codes.store'), [
                'affiliate_id' => $affiliate1->id,
                'campaign_id' => $campaign1->id,
                'code' => 'SAMECODE',
                'status' => 'active',
            ]);

        $response->assertStatus(201);
    }

    public function test_can_update_promo_code(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $promoCode = MerchantPortalPromoCode::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => Affiliate::factory()->create(['workspace_id' => $workspace->id])->id,
            'campaign_id' => MerchantPortalCampaign::factory()->create(['workspace_id' => $workspace->id])->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('promo-codes.update', $promoCode), [
                'status' => 'inactive',
            ]);

        $response->assertStatus(200);
        $this->assertEquals('inactive', $promoCode->fresh()->status);
    }

    public function test_can_delete_promo_code(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $promoCode = MerchantPortalPromoCode::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => Affiliate::factory()->create(['workspace_id' => $workspace->id])->id,
            'campaign_id' => MerchantPortalCampaign::factory()->create(['workspace_id' => $workspace->id])->id,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson(route('promo-codes.destroy', $promoCode));

        $response->assertStatus(204);
        $this->assertDatabaseMissing('promo_codes', ['id' => $promoCode->id]);
    }
}
