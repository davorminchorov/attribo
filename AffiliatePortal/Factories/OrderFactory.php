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
            'subtotal_denars' => 1000,
            'discount_denars' => 0,
            'tax_denars' => 180,
            'shipping_denars' => 50,
            'total_denars' => 1230,
            'occurred_at' => now(),
        ];
    }
}
