<?php

namespace Integration\RefundProcessing\Tests\Feature;

use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\Order;
use Tests\TestCase;

class RefundProcessingTest extends TestCase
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
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_ref',
        ]);

        $response = $this->postJson("/api/integrations/orders/{$order->external_id}/refunds");

        $response->assertStatus(401);
    }

    public function test_it_rejects_invalid_workspace_secret_key(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_ref',
        ]);

        $response = $this->withHeaders(['X-Workspace-Secret' => 'invalid'])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds");

        $response->assertStatus(401);
    }

    public function test_it_can_process_a_full_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_ref',
            'status' => 'paid',
            'total_amount' => 500,
            'currency' => 'MKD',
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
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'external_id' => 'order_ref',
            'status' => 'refunded',
        ]);
    }

    public function test_it_can_process_a_partial_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_partial',
            'status' => 'paid',
            'total_amount' => 1000,
            'currency' => 'MKD',
        ]);

        $payload = [
            'event_id' => 'evt_ref_partial',
            'amount' => 500,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds", $payload);

        $response->assertStatus(200);
        $this->assertEquals('partially_refunded', $order->fresh()->status);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'partially_refunded',
        ]);
    }

    public function test_it_treats_refund_exceeding_total_as_full_refund(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_over',
            'status' => 'paid',
            'total_amount' => 500,
            'currency' => 'MKD',
        ]);

        $payload = [
            'event_id' => 'evt_ref_over',
            'amount' => 1000,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds", $payload);

        $response->assertStatus(200);
        $this->assertEquals('refunded', $order->fresh()->status);
    }

    public function test_it_returns_404_for_non_existent_order(): void
    {
        $payload = [
            'event_id' => 'evt_ref_404',
            'amount' => 500,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson('/api/integrations/orders/nonexistent/refunds', $payload);

        $response->assertStatus(404);
    }

    public function test_it_validates_required_fields(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_validate',
        ]);

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds", []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['event_id', 'amount', 'currency', 'occurred_at']);
    }

    public function test_it_validates_amount_is_numeric(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_numeric',
        ]);

        $payload = [
            'event_id' => 'evt_ref_numeric',
            'amount' => 'invalid',
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds", $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
    }

    public function test_it_validates_amount_is_positive(): void
    {
        $order = Order::factory()->create([
            'workspace_id' => $this->workspace->id,
            'external_id' => 'order_positive',
        ]);

        $payload = [
            'event_id' => 'evt_ref_positive',
            'amount' => -100,
            'currency' => 'MKD',
            'occurred_at' => now()->toIso8601String(),
        ];

        $response = $this->withHeaders(['X-Workspace-Secret' => $this->secretKey])
            ->postJson("/api/integrations/orders/{$order->external_id}/refunds", $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
    }
}
