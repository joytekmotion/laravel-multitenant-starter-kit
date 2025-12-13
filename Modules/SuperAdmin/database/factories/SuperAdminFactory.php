<?php

namespace Modules\SuperAdmin\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Modules\SuperAdmin\Models\SuperAdmin;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Modules\SuperAdmin\Models\SuperAdmin>
 */
class SuperAdminFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = SuperAdmin::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode([
                'recovery-code-1', 'recovery-code-2', 'recovery-code-3', 'recovery-code-4',
                'recovery-code-5', 'recovery-code-6', 'recovery-code-7', 'recovery-code-8',
            ])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Indicate that the model does not have two-factor authentication configured.
     */
    public function withoutTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }
}
