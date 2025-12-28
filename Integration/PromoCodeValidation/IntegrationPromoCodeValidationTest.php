<?php

namespace Integration\PromoCodeValidation;

use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;
use Tests\TestCase;

class IntegrationPromoCodeValidationTest extends TestCase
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

    public function test_it_can_validate_a_promo_code(): void
    {
        $promoCode = MerchantPortalPromoCode::factory()->create([
            'workspace_id' => $this->workspace->id,
            'code' => 'WELCOME50',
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
}
