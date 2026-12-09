<?php

namespace Database\Factories;

use App\Enums\RoutineType;
use App\Models\Routine;
use App\Models\User;
use App\Services\PrivacyMaskService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Routine>
 */
class RoutineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $originLat = -20.2569;
        $originLng = -40.2683;
        $masked = app(PrivacyMaskService::class)->maskCoordinates($originLat, $originLng, 'factory');

        return [
            'user_id' => User::factory(),
            'vehicle_id' => null,
            'title' => 'Jardim Camburi → UFES Goiabeiras',
            'role_in_routine' => RoutineType::DRIVER,
            'origin_label' => 'Rua Carlos Martins, 420, Jardim Camburi, Vitória',
            'origin_lat' => $originLat,
            'origin_lng' => $originLng,
            'origin_public_lat' => $masked['lat'],
            'origin_public_lng' => $masked['lng'],
            'destination_label' => 'UFES — Campus Goiabeiras, Vitória',
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 5.0,
            'seats' => 3,
            'is_active' => true,
        ];
    }

    public function passenger(): static
    {
        return $this->state(fn () => [
            'role_in_routine' => RoutineType::PASSENGER,
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 0.0,
            'seats' => 1,
        ]);
    }

    public function driver(int $seats = 3, float $detourRadiusKm = 5.0): static
    {
        return $this->state(fn () => [
            'role_in_routine' => RoutineType::DRIVER,
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => $detourRadiusKm,
            'seats' => $seats,
        ]);
    }
}
