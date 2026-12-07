<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'model' => fake()->randomElement(['Hyundai HB20', 'Volkswagen Polo', 'Toyota Corolla', 'Chevrolet Onix', 'Fiat Argo']),
            'color' => fake()->randomElement(['Prata', 'Branco', 'Cinza', 'Preto']),
            'plate' => strtoupper(fake()->bothify('???-#?##')),
            'default_seats' => 3,
        ];
    }
}
