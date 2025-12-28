<?php

namespace MerchantPortal\PromoCodeManagement;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode>
 */
class MerchantPortalPromoCodeFactory extends Factory
{
    protected $model = MerchantPortalPromoCode::class;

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
            'code' => strtoupper(fake()->unique()->bothify('??-####')),
            'status' => 'active',
        ];
    }
}
