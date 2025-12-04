<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        $company = fake()->company();
        $slug = str($company)->slug()->lower()->toString().'-'.fake()->randomNumber(3);

        return [
            'id' => $slug,
            'name' => $company,
            'slug' => $slug,
            'data' => null,
            'plan_id' => null,
            'trial_ends_at' => now()->addDays(14),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function trialExpired(): static
    {
        return $this->state(fn (array $attributes) => [
            'trial_ends_at' => now()->subDays(1),
        ]);
    }
}
