<?php

namespace MerchantPortal\ContractConfiguration\Tests\Unit;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MerchantPortal\ContractConfiguration\AffiliateContract;
use MerchantPortal\ContractConfiguration\AffiliateContractPolicy;
use Tests\TestCase;

class AffiliateContractPolicyTest extends TestCase
{
    use RefreshDatabase;

    private AffiliateContractPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new AffiliateContractPolicy;
    }

    public function test_view_any_allows_all_users(): void
    {
        $result = $this->policy->viewAny();

        $this->assertTrue($result);
    }

    public function test_view_allows_user_from_same_workspace(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $contract = AffiliateContract::factory()->create(['workspace_id' => $workspace->id]);

        $result = $this->policy->view($user, $contract);

        $this->assertTrue($result);
    }

    public function test_view_denies_user_from_different_workspace(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace1->id]);
        $contract = AffiliateContract::factory()->create(['workspace_id' => $workspace2->id]);

        $result = $this->policy->view($user, $contract);

        $this->assertFalse($result);
    }

    public function test_create_allows_all_users(): void
    {
        $result = $this->policy->create();

        $this->assertTrue($result);
    }

    public function test_update_allows_user_from_same_workspace(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $contract = AffiliateContract::factory()->create(['workspace_id' => $workspace->id]);

        $result = $this->policy->update($user, $contract);

        $this->assertTrue($result);
    }

    public function test_update_denies_user_from_different_workspace(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace1->id]);
        $contract = AffiliateContract::factory()->create(['workspace_id' => $workspace2->id]);

        $result = $this->policy->update($user, $contract);

        $this->assertFalse($result);
    }

    public function test_delete_allows_user_from_same_workspace(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $contract = AffiliateContract::factory()->create(['workspace_id' => $workspace->id]);

        $result = $this->policy->delete($user, $contract);

        $this->assertTrue($result);
    }

    public function test_delete_denies_user_from_different_workspace(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace1->id]);
        $contract = AffiliateContract::factory()->create(['workspace_id' => $workspace2->id]);

        $result = $this->policy->delete($user, $contract);

        $this->assertFalse($result);
    }

    public function test_restore_denies_all_users(): void
    {
        $result = $this->policy->restore();

        $this->assertFalse($result);
    }

    public function test_force_delete_denies_all_users(): void
    {
        $result = $this->policy->forceDelete();

        $this->assertFalse($result);
    }

    public function test_workspace_isolation_prevents_cross_workspace_view(): void
    {
        $workspace1 = Workspace::factory()->create(['name' => 'Workspace 1']);
        $workspace2 = Workspace::factory()->create(['name' => 'Workspace 2']);

        $user1 = User::factory()->create(['workspace_id' => $workspace1->id]);
        $user2 = User::factory()->create(['workspace_id' => $workspace2->id]);

        $contract1 = AffiliateContract::factory()->create(['workspace_id' => $workspace1->id]);
        $contract2 = AffiliateContract::factory()->create(['workspace_id' => $workspace2->id]);

        // User 1 can view their own contract
        $this->assertTrue($this->policy->view($user1, $contract1));

        // User 1 cannot view user 2's contract
        $this->assertFalse($this->policy->view($user1, $contract2));

        // User 2 can view their own contract
        $this->assertTrue($this->policy->view($user2, $contract2));

        // User 2 cannot view user 1's contract
        $this->assertFalse($this->policy->view($user2, $contract1));
    }

    public function test_workspace_isolation_prevents_cross_workspace_update(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();

        $user1 = User::factory()->create(['workspace_id' => $workspace1->id]);
        $contract2 = AffiliateContract::factory()->create(['workspace_id' => $workspace2->id]);

        $this->assertFalse($this->policy->update($user1, $contract2));
    }

    public function test_workspace_isolation_prevents_cross_workspace_delete(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();

        $user1 = User::factory()->create(['workspace_id' => $workspace1->id]);
        $contract2 = AffiliateContract::factory()->create(['workspace_id' => $workspace2->id]);

        $this->assertFalse($this->policy->delete($user1, $contract2));
    }
}
