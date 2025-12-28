<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Integration\CommissionEntry;
use Integration\Order;
use MerchantPortal\Affiliate;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Integration\CommissionEntry>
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
