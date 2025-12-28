<?php

namespace Database\Factories;

use Commission\Affiliate;
use Commission\CommissionEntry;
use Commission\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Commission\CommissionEntry>
 */
class CommissionEntryFactory extends Factory
{
    protected $model = CommissionEntry::class;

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
            'order_id' => Order::factory(),
            'external_event_id' => fake()->unique()->uuid(),
            'type' => 'earning',
            'reason' => 'order_paid',
            'amount_denars' => 1000,
            'occurred_at' => now(),
            'rule_snapshot' => ['config' => ['percent' => 10]],
        ];
    }
}
