<?php

namespace MerchantPortal\ContractConfiguration\Factories;

use App\Models\Affiliate;
use App\Models\Workspace;
use MerchantPortal\ContractConfiguration\Models\MerchantPortalAffiliateContract;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\ContractConfiguration\Models\MerchantPortalAffiliateContract>
 */
class MerchantPortalAffiliateContractFactory extends Factory
{
    protected $model = MerchantPortalAffiliateContract::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'affiliate_id' => Affiliate::factory(),
            'status' => 'active',
            'commission_type' => 'percent_net',
            'config' => ['percent' => 10],
            'starts_at' => now(),
        ];
    }
}
