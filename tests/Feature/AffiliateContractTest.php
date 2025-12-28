<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateContract;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AffiliateContractTest extends TestCase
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
        AffiliateContract::factory()->create([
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
}
