<?php

namespace MerchantPortal\PromoCodeManagement\Tests\Unit;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MerchantPortal\PromoCodeManagement\PromoCode;
use MerchantPortal\PromoCodeManagement\PromoCodePolicy;
use Tests\TestCase;

class PromoCodePolicyTest extends TestCase
{
    use RefreshDatabase;

    private PromoCodePolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new PromoCodePolicy;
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
        $promoCode = PromoCode::factory()->create(['workspace_id' => $workspace->id]);

        $result = $this->policy->view($user, $promoCode);

        $this->assertTrue($result);
    }

    public function test_view_denies_user_from_different_workspace(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace1->id]);
        $promoCode = PromoCode::factory()->create(['workspace_id' => $workspace2->id]);

        $result = $this->policy->view($user, $promoCode);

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
        $promoCode = PromoCode::factory()->create(['workspace_id' => $workspace->id]);

        $result = $this->policy->update($user, $promoCode);

        $this->assertTrue($result);
    }

    public function test_update_denies_user_from_different_workspace(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace1->id]);
        $promoCode = PromoCode::factory()->create(['workspace_id' => $workspace2->id]);

        $result = $this->policy->update($user, $promoCode);

        $this->assertFalse($result);
    }

    public function test_delete_allows_user_from_same_workspace(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace->id]);
        $promoCode = PromoCode::factory()->create(['workspace_id' => $workspace->id]);

        $result = $this->policy->delete($user, $promoCode);

        $this->assertTrue($result);
    }

    public function test_delete_denies_user_from_different_workspace(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();
        $user = User::factory()->create(['workspace_id' => $workspace1->id]);
        $promoCode = PromoCode::factory()->create(['workspace_id' => $workspace2->id]);

        $result = $this->policy->delete($user, $promoCode);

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

        $promoCode1 = PromoCode::factory()->create(['workspace_id' => $workspace1->id]);
        $promoCode2 = PromoCode::factory()->create(['workspace_id' => $workspace2->id]);

        // User 1 can view their own promo code
        $this->assertTrue($this->policy->view($user1, $promoCode1));

        // User 1 cannot view user 2's promo code
        $this->assertFalse($this->policy->view($user1, $promoCode2));

        // User 2 can view their own promo code
        $this->assertTrue($this->policy->view($user2, $promoCode2));

        // User 2 cannot view user 1's promo code
        $this->assertFalse($this->policy->view($user2, $promoCode1));
    }

    public function test_workspace_isolation_prevents_cross_workspace_update(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();

        $user1 = User::factory()->create(['workspace_id' => $workspace1->id]);
        $promoCode2 = PromoCode::factory()->create(['workspace_id' => $workspace2->id]);

        $this->assertFalse($this->policy->update($user1, $promoCode2));
    }

    public function test_workspace_isolation_prevents_cross_workspace_delete(): void
    {
        $workspace1 = Workspace::factory()->create();
        $workspace2 = Workspace::factory()->create();

        $user1 = User::factory()->create(['workspace_id' => $workspace1->id]);
        $promoCode2 = PromoCode::factory()->create(['workspace_id' => $workspace2->id]);

        $this->assertFalse($this->policy->delete($user1, $promoCode2));
    }
}
