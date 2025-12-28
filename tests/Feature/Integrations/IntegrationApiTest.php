<?php

namespace Tests\Feature\Integrations;

use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationApiTest extends TestCase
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
        $response = $this->postJson('/api/integrations/orders');
        $response->assertStatus(401);
    }

    public function test_it_rejects_invalid_workspace_secret_key(): void
    {
        $response = $this->withHeaders(['X-Workspace-Secret' => 'invalid'])
            ->postJson('/api/integrations/orders');
        $response->assertStatus(401);
    }

    public function test_it_can_ingest_an_order(): void
    {
        $payload = [
            'external_id' => 'order_123',
            'event_id' => 'evt_1',
            'status' => 'paid',
            'promo_code' => 'SAVE10',
            'subtotal' => 1000,
            'discount' => 100,
            'tax' => 180,
            'shipping' => 50,
            'total' => 1130, // 1000 - 100 + 180 + 50 = 1130
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_123',
            'external_event_id' => 'evt_1',
            'needs_review' => false,
        ]);
    }

    public function test_it_flags_order_for_review_on_totals_mismatch(): void
    {
        $payload = [
            'external_id' => 'order_124',
            'event_id' => 'evt_2',
            'status' => 'paid',
            'promo_code' => 'SAVE10',
            'subtotal' => 1000,
            'discount' => 100,
            'tax' => 180,
            'shipping' => 50,
            'total' => 2000, // Mismatch
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'external_id' => 'order_124',
            'needs_review' => true,
        ]);
    }

    public function test_it_handles_idempotency_for_orders(): void
    {
        $payload = [
            'external_id' => 'order_125',
            'event_id' => 'evt_3',
            'status' => 'paid',
            'subtotal' => 1000,
            'discount' => 0,
            'tax' => 0,
            'shipping' => 0,
            'total' => 1000,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders', $payload);

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders', $payload);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Event already processed.']);
        $this->assertEquals(1, Order::where('external_event_id', 'evt_3')->count());
    }

    public function test_it_can_process_a_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_ref',
            'status' => 'paid',
            'total_denars' => 500,
        ]);

        $payload = [
            'event_id' => 'evt_ref_1',
            'amount' => 500,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds", $payload);

        $response->assertStatus(200);
        $this->assertEquals('refunded', $order->fresh()->status);
    }

    public function test_it_can_validate_a_promo_code(): void
    {
        $promoCode = PromoCode::factory()->create([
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
