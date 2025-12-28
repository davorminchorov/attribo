<?php

namespace MerchantPortal\PromoCodeManagement;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Workspace;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\MerchantPortal\PromoCodeManagement\MerchantPortalCampaign>
 */
class MerchantPortalCampaignFactory extends Factory
{
    protected $model = MerchantPortalCampaign::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->words(3, true),
            'status' => 'active',
        ];
    }
}
