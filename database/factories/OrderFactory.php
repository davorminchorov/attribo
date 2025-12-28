<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => \App\Models\Workspace::factory(),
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
