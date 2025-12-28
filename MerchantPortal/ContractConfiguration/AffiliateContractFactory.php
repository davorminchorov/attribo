<?php

namespace MerchantPortal\ContractConfiguration;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use MerchantPortal\Affiliate;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<AffiliateContract>
 */
class AffiliateContractFactory extends Factory
{
    protected $model = AffiliateContract::class;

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
