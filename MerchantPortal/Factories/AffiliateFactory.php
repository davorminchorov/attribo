<?php

namespace MerchantPortal\Factories;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use MerchantPortal\Affiliate;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\MerchantPortal\Affiliate>
 */
final class AffiliateFactory extends Factory
{
    /**
     * @var class-string<Affiliate>
     */
    protected $model = Affiliate::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'display_name' => fake()->name(),
            'status' => 'active',
        ];
    }
}
