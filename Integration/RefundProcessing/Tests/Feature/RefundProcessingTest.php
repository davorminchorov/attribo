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
}
