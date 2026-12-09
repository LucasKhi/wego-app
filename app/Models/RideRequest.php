<?php

namespace App\Models;

use App\Enums\MatchRequestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RideRequest extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'driver_routine_id',
        'passenger_routine_id',
        'requested_by_user_id',
        'selected_days',
        'meeting_point_label',
        'meeting_lat',
        'meeting_lng',
        'dropoff_label',
        'dropoff_lat',
        'dropoff_lng',
        'shared_distance_km',
        'driver_route_distance_km',
        'distance_source',
        'base_rate_per_km_brl',
        'service_fee_percent',
        'minimum_contribution_brl',
        'base_contribution_brl',
        'service_fee_brl',
        'total_passenger_brl',
        'pricing_snapshot',
        'estimated_cost_split',
        'status',
        'responded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selected_days' => 'array',
            'meeting_lat' => 'float',
            'meeting_lng' => 'float',
            'dropoff_lat' => 'float',
            'dropoff_lng' => 'float',
            'shared_distance_km' => 'float',
            'driver_route_distance_km' => 'float',
            'base_rate_per_km_brl' => 'float',
            'service_fee_percent' => 'float',
            'minimum_contribution_brl' => 'float',
            'base_contribution_brl' => 'float',
            'service_fee_brl' => 'float',
            'total_passenger_brl' => 'float',
            'pricing_snapshot' => 'array',
            'estimated_cost_split' => 'float',
            'status' => MatchRequestStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    public function driverRoutine(): BelongsTo
    {
        return $this->belongsTo(Routine::class, 'driver_routine_id');
    }

    public function passengerRoutine(): BelongsTo
    {
        return $this->belongsTo(Routine::class, 'passenger_routine_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(RideTrip::class);
    }

    public function isDriver(User $user): bool
    {
        return $this->driverRoutine?->user_id === $user->id;
    }

    public function isPassenger(User $user): bool
    {
        return $this->passengerRoutine?->user_id === $user->id;
    }

    public function isParticipant(User $user): bool
    {
        return $this->isDriver($user) || $this->isPassenger($user);
    }

    /**
     * Returns the immutable pricing breakdown frozen on this RideRequest.
     *
     * @return array<string, mixed>
     */
    public function toPricingArray(): array
    {
        $snapshot = is_array($this->pricing_snapshot) ? $this->pricing_snapshot : [];
        $baseRate = $this->base_rate_per_km_brl ?? ($snapshot['base_rate_per_km_brl'] ?? null);
        $baseContribution = $this->base_contribution_brl ?? ($snapshot['base_contribution_brl'] ?? $this->estimated_cost_split ?? 0.0);
        $serviceFee = $this->service_fee_brl ?? ($snapshot['service_fee_brl'] ?? 0.0);
        $totalPassenger = $this->total_passenger_brl ?? ($snapshot['total_passenger_brl'] ?? $this->estimated_cost_split ?? 0.0);

        return [
            'shared_distance_km' => $this->shared_distance_km !== null
                ? round((float) $this->shared_distance_km, 3)
                : ($snapshot['shared_distance_km'] ?? null),
            'driver_route_distance_km' => $this->driver_route_distance_km !== null
                ? round((float) $this->driver_route_distance_km, 3)
                : ($snapshot['driver_route_distance_km'] ?? null),
            'distance_source' => $this->distance_source ?? ($snapshot['distance_source'] ?? 'osrm'),
            'base_rate_per_km_brl' => $baseRate !== null ? round((float) $baseRate, 6) : null,
            'base_rate_per_km_formatted' => $snapshot['base_rate_per_km_formatted']
                ?? ($baseRate !== null ? number_format((float) $baseRate, 6, '.', '') : null),
            'service_fee_percent' => $this->service_fee_percent !== null
                ? round((float) $this->service_fee_percent, 2)
                : ($snapshot['service_fee_percent'] ?? (float) config('wego.pricing.service_fee_percent', 12.0)),
            'minimum_contribution_brl' => $this->minimum_contribution_brl !== null
                ? round((float) $this->minimum_contribution_brl, 2)
                : ($snapshot['minimum_contribution_brl'] ?? (float) config('wego.pricing.minimum_contribution_brl', 2.50)),
            'minimum_applied' => (bool) ($snapshot['minimum_applied'] ?? false),
            'base_contribution_brl' => round((float) $baseContribution, 2),
            'service_fee_brl' => round((float) $serviceFee, 2),
            'total_passenger_brl' => round((float) $totalPassenger, 2),
            'driver_receives_brl' => round((float) $baseContribution, 2),
            'app_receives_brl' => round((float) $serviceFee, 2),
            'refund_amount_brl' => 0.0,
            'refund_status' => 'none',
        ];
    }
}
