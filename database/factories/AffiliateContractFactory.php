<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AffiliateContract>
 */
class AffiliateContractFactory extends Factory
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
            'affiliate_id' => \App\Models\Affiliate::factory(),
            'status' => 'active',
            'commission_type' => 'percent_net',
            'config' => ['percent' => 10],
            'starts_at' => now(),
        ];
    }
}
