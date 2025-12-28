<?php

namespace MerchantPortal\ContractConfiguration\Tests\Feature;

use App\Models\Affiliate;
use App\Models\User;
use App\Models\Workspace;
use MerchantPortal\ContractConfiguration\Models\MerchantPortalAffiliateContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantPortalAffiliateContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_affiliate_can_have_only_one_active_contract(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
        ]);

        // Create the first active contract
        MerchantPortalAffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
        ]);

        // Attempt to create a second active contract
        $response = $this->actingAs($user)
            ->postJson(route('affiliate-contracts.store'), [
                'affiliate_id' => $affiliate->id,
                'status' => 'active',
                'commission_type' => 'percent_net',
                'config' => ['rate' => 10],
                'starts_at' => now()->toDateTimeString(),
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);
    }

    public function test_can_list_affiliate_contracts_for_workspace(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $otherWorkspace = Workspace::factory()->create();

        MerchantPortalAffiliateContract::factory()->count(3)->create(['workspace_id' => $workspace->id, 'affiliate_id' => Affiliate::factory()->create(['workspace_id' => $workspace->id])->id]);
        MerchantPortalAffiliateContract::factory()->create(['workspace_id' => $otherWorkspace->id, 'affiliate_id' => Affiliate::factory()->create(['workspace_id' => $otherWorkspace->id])->id]);

        $response = $this->actingAs($user)
            ->getJson(route('affiliate-contracts.index'));

        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }

    public function test_can_update_affiliate_contract(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $contract = MerchantPortalAffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => Affiliate::factory()->create(['workspace_id' => $workspace->id])->id,
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('affiliate-contracts.update', $contract), [
                'status' => 'active',
            ]);

        $response->assertStatus(200);
        $this->assertEquals('active', $contract->fresh()->status);
    }

    public function test_cannot_update_contract_to_active_if_another_is_active(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $affiliate = Affiliate::factory()->create(['workspace_id' => $workspace->id]);

        MerchantPortalAffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'active',
        ]);

        $contract = MerchantPortalAffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => $affiliate->id,
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('affiliate-contracts.update', $contract), [
                'status' => 'active',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);
    }

    public function test_can_delete_affiliate_contract(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $contract = MerchantPortalAffiliateContract::factory()->create([
            'workspace_id' => $workspace->id,
            'affiliate_id' => Affiliate::factory()->create(['workspace_id' => $workspace->id])->id,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson(route('affiliate-contracts.destroy', $contract));

        $response->assertStatus(204);
        $this->assertDatabaseMissing('affiliate_contracts', ['id' => $contract->id]);
    }
}
