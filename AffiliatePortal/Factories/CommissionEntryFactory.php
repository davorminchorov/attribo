<?php

namespace AffiliatePortal\Factories;

use AffiliatePortal\Affiliate;
use AffiliatePortal\CommissionEntry;
use AffiliatePortal\Order;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\AffiliatePortal\CommissionEntry>
 */
final class CommissionEntryFactory extends Factory
{
    /**
     * @var class-string<CommissionEntry>
     */
    protected $model = CommissionEntry::class;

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
            'order_id' => Order::factory(),
            'external_event_id' => fake()->unique()->uuid(),
            'type' => 'earning',
            'reason' => 'order_paid',
            'amount' => 1000,
            'currency' => 'MKD',
            'occurred_at' => now(),
            'rule_snapshot' => ['config' => ['percent' => 10]],
        ];
    }

    public function usd(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => 'USD',
        ]);
    }

    public function adjustment(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'adjustment',
            'reason' => 'refund',
            'amount' => -500,
        ]);
    }
}
