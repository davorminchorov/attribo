<?php

namespace AffiliatePortal\Factories;

use AffiliatePortal\Affiliate;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\AffiliatePortal\Affiliate>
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
