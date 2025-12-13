<?php

namespace Modules\Billing\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Billing\Models\Plan;

class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'slug' => $this->faker->unique()->slug(),
            'stripe_price_id' => $this->faker->optional()->regexify('price_[A-Za-z0-9]{24}'),
            'paypal_plan_id' => $this->faker->optional()->regexify('P-[A-Z0-9]{17}'),
            'price' => $this->faker->randomFloat(2, 9.99, 999.99),
            'features' => [
                'feature_1' => $this->faker->sentence(),
                'feature_2' => $this->faker->sentence(),
                'feature_3' => $this->faker->sentence(),
            ],
            'is_active' => $this->faker->boolean(80),
            'sort_order' => $this->faker->numberBetween(0, 100),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
