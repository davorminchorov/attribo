<?php

namespace MerchantPortal\PromoCodeManagement;

use Illuminate\Database\Eloquent\Factories\Factory;
use MerchantPortal\Affiliate;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<PromoCode>
 */
class PromoCodeFactory extends Factory
{
    protected $model = PromoCode::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => \App\Models\Workspace::factory(),
            'affiliate_id' => Affiliate::factory(),
            'code' => strtoupper(fake()->unique()->bothify('??-####')),
            'status' => 'active',
        ];
    }
}
