<?php

namespace Integration\PromoCodeValidation\Tests\Feature;

use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\PromoCode;
use MerchantPortal\Affiliate;
use Tests\TestCase;

class PromoCodeValidationTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private string $secretKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workspace = Workspace::factory()->create();
        $this->workspace->rotateSecretKey();
        $this->secretKey = $this->workspace->secret_key;
    }

    public function test_it_requires_workspace_secret_key(): void
    {
        $response = $this->getJson('/api/integrations/promo-codes/WELCOME50');

        $response->assertStatus(401);
    }

    public function test_it_rejects_invalid_workspace_secret_key(): void
    {
        $response = $this->withHeaders(['X-Workspace-Secret' => 'invalid'])
            ->getJson('/api/integrations/promo-codes/WELCOME50');

        $response->assertStatus(401);
    }

    public function test_it_can_validate_an_active_promo_code(): void
    {
        $affiliate = Affiliate::factory()->create([
            'workspace_id' => $this->workspace->id,
        ]);

        $promoCode = PromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'affiliate_id' => $affiliate->id,
            'code' => 'WELCOME50',
            'status' => 'active',
        ]);

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->getJson("/api/integrations/promo-codes/{$promoCode->code}");

        $response->assertStatus(200);
        $response->assertJson([
            'valid' => true,
            'code' => 'WELCOME50',
        ]);
    }

    public function test_it_returns_404_for_invalid_promo_code(): void
    {
        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->getJson('/api/integrations/promo-codes/NONEXISTENT');

        $response->assertStatus(404);
        $response->assertJson(['valid' => false]);
    }

    public function test_it_only_validates_promo_codes_within_workspace(): void
    {
        $otherWorkspace = Workspace::factory()->create();
        $otherAffiliate = Affiliate::factory()->create([
            'workspace_id' => $otherWorkspace->id,
        ]);

        $otherPromoCode = PromoCode::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'affiliate_id' => $otherAffiliate->id,
            'code' => 'OTHERWORKSPACE',
            'status' => 'active',
        ]);

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->getJson("/api/integrations/promo-codes/{$otherPromoCode->code}");

        $response->assertStatus(404);
        $response->assertJson(['valid' => false]);
    }
}
