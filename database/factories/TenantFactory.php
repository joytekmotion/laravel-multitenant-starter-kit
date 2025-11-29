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
        $subdomain = str($company)->slug()->lower()->toString();

        return [
            'id' => $subdomain.'-'.fake()->randomNumber(3),
            'name' => $company,
            'email' => fake()->companyEmail(),
            'plan' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ];
    }
}
