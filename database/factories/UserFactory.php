<?php

namespace Database\Factories;

use App\Enums\UserGender;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('WeGo@2026!'),
            'phone' => '(27) 9'.fake()->numerify('####-####'),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'gender' => UserGender::PREFER_NOT_TO_SAY,
            'role' => UserRole::USER,
            'organization_name' => fake()->randomElement(['UFES', 'IFES Vitória', 'Findes', 'ArcelorMittal Tubarão', 'Hospital Meridional']),
            'is_verified' => true,
            'rating_avg' => 4.9,
            'trips_count' => fake()->numberBetween(0, 25),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::ADMIN,
            'email_verified_at' => now(),
            'is_verified' => true,
        ]);
    }

    public function female(): static
    {
        return $this->state(fn (array $attributes) => [
            'gender' => UserGender::FEMALE,
        ]);
    }

    public function male(): static
    {
        return $this->state(fn (array $attributes) => [
            'gender' => UserGender::MALE,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
            'is_verified' => false,
        ]);
    }
}
