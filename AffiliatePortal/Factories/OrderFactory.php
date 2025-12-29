<?php

namespace AffiliatePortal\Factories;

use AffiliatePortal\Order;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\AffiliatePortal\Order>
 */
final class OrderFactory extends Factory
{
    /**
     * @var class-string<Order>
     */
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'external_id' => fake()->unique()->uuid(),
            'status' => 'paid',
            'needs_review' => false,
            'attribution_status' => 'unattributed',
            'currency' => 'MKD',
            'subtotal_amount' => 1000,
            'discount_amount' => 0,
            'tax_amount' => 180,
            'shipping_amount' => 50,
            'total_amount' => 1230,
            'occurred_at' => now(),
        ];
    }

    public function usd(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => 'USD',
        ]);
    }

    public function eur(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => 'EUR',
        ]);
    }
}
