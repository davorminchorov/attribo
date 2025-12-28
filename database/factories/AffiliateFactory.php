<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use MerchantPortal\Affiliate;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\MerchantPortal\Affiliate>
 */
class AffiliateFactory extends Factory
{
    protected $model = Affiliate::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => \App\Models\Workspace::factory(),
            'display_name' => fake()->name(),
            'status' => 'active',
        ];
    }
}
