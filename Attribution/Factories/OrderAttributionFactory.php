<?php

namespace Attribution\Factories;

use Attribution\OrderAttribution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Attribution\OrderAttribution>
 */
final class OrderAttributionFactory extends Factory
{
    /**
     * @var class-string<OrderAttribution>
     */
    protected $model = OrderAttribution::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            //
        ];
    }
}
