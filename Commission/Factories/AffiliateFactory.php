<?php

namespace Commission\Factories;

use App\Models\Workspace;
use Commission\Affiliate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Commission\Affiliate>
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
            'status' => 'active',
        ];
    }
}
