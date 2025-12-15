<?php

namespace Modules\Billing\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Billing\Models\Feature;

class FeatureFactory extends Factory
{
    protected $model = Feature::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'slug' => $this->faker->unique()->slug(),
            'description' => $this->faker->sentence(),
            'category' => $this->faker->randomElement(['core', 'reporting', 'support', 'integrations', 'security', 'customization']),
            'is_active' => true,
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

    public function core(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'core',
        ]);
    }

    public function reporting(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'reporting',
        ]);
    }
}
