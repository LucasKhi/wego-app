<?php

namespace App\Models;

use App\Enums\MatchRequestStatus;
use App\Enums\RoutineType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Routine extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'vehicle_id',
        'title',
        'role_in_routine',
        'origin_label',
        'origin_lat',
        'origin_lng',
        'origin_public_lat',
        'origin_public_lng',
        'destination_label',
        'destination_lat',
        'destination_lng',
        'days_of_week',
        'departure_time',
        'time_tolerance_minutes',
        'detour_radius_km',
        'seats',
        'is_active',
        'women_only',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role_in_routine' => RoutineType::class,
            'origin_lat' => 'float',
            'origin_lng' => 'float',
            'origin_public_lat' => 'float',
            'origin_public_lng' => 'float',
            'destination_lat' => 'float',
            'destination_lng' => 'float',
            'days_of_week' => 'array',
            'time_tolerance_minutes' => 'integer',
            'detour_radius_km' => 'float',
            'seats' => 'integer',
            'is_active' => 'boolean',
            'women_only' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driverRideRequests(): HasMany
    {
        return $this->hasMany(RideRequest::class, 'driver_routine_id');
    }

    public function passengerRideRequests(): HasMany
    {
        return $this->hasMany(RideRequest::class, 'passenger_routine_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForRole(Builder $query, RoutineType $role): Builder
    {
        return $query->where('role_in_routine', $role->value);
    }

    /**
     * Departure time converted to minutes from midnight (0..1439).
     */
    public function departureMinutes(): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', substr((string) $this->departure_time, 0, 5)));

        return ($hours * 60) + $minutes;
    }

    /**
     * Remaining seats on a driver routine for a specific set of days,
     * computed from accepted ride requests overlapping any of those days.
     *
     * @param  list<string>|null  $days
     */
    public function availableSeats(?array $days = null): int
    {
        if ($this->role_in_routine !== RoutineType::DRIVER) {
            return 0;
        }

        $targetDays = $days ?? ($this->days_of_week ?? []);
        if ($targetDays === []) {
            return $this->seats;
        }

        $acceptedRequests = $this->driverRideRequests()
            ->where('status', MatchRequestStatus::ACCEPTED->value)
            ->get(['selected_days']);

        $maxOccupiedOnAnyDay = 0;

        foreach ($targetDays as $day) {
            $occupied = 0;
            foreach ($acceptedRequests as $request) {
                if (in_array($day, $request->selected_days ?? [], true)) {
                    $occupied++;
                }
            }
            $maxOccupiedOnAnyDay = max($maxOccupiedOnAnyDay, $occupied);
        }

        return max(0, $this->seats - $maxOccupiedOnAnyDay);
    }
}
