<?php

namespace App\Models;

use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RideTrip extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ride_request_id',
        'scheduled_date',
        'departure_time',
        'driver_confirmed',
        'passenger_confirmed',
        'status',
        'boarding_code',
        'arrived_at',
        'boarded_at',
        'completed_at',
        'shared_distance_km',
        'driver_route_distance_km',
        'base_contribution_brl',
        'service_fee_brl',
        'total_passenger_brl',
        'pricing_snapshot',
        'refund_amount_brl',
        'refund_status',
        'pricing_adjusted_at',
        'cancelled_by_user_id',
        'cancelled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date:Y-m-d',
            'driver_confirmed' => 'boolean',
            'passenger_confirmed' => 'boolean',
            'status' => TripStatus::class,
            'arrived_at' => 'datetime',
            'boarded_at' => 'datetime',
            'completed_at' => 'datetime',
            'shared_distance_km' => 'float',
            'driver_route_distance_km' => 'float',
            'base_contribution_brl' => 'float',
            'service_fee_brl' => 'float',
            'total_passenger_brl' => 'float',
            'pricing_snapshot' => 'array',
            'refund_amount_brl' => 'float',
            'pricing_adjusted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function rideRequest(): BelongsTo
    {
        return $this->belongsTo(RideRequest::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class);
    }

    public function counterpartFor(User $user): ?User
    {
        $request = $this->rideRequest;
        if (! $request) {
            return null;
        }

        if ($request->isDriver($user)) {
            return $request->passengerRoutine?->user;
        }

        if ($request->isPassenger($user)) {
            return $request->driverRoutine?->user;
        }

        return null;
    }

    /**
     * Returns the immutable pricing breakdown frozen on this RideTrip (falling back to RideRequest).
     *
     * @return array<string, mixed>
     */
    public function toPricingArray(): array
    {
        $snapshot = is_array($this->pricing_snapshot) ? $this->pricing_snapshot : [];
        $fallback = $this->rideRequest?->toPricingArray() ?? [];

        $baseContribution = $this->base_contribution_brl
            ?? ($snapshot['base_contribution_brl'] ?? ($fallback['base_contribution_brl'] ?? 0.0));
        $serviceFee = $this->service_fee_brl
            ?? ($snapshot['service_fee_brl'] ?? ($fallback['service_fee_brl'] ?? 0.0));
        $totalPassenger = $this->total_passenger_brl
            ?? ($snapshot['total_passenger_brl'] ?? ($fallback['total_passenger_brl'] ?? 0.0));
        $baseRateFormatted = $snapshot['base_rate_per_km_formatted']
            ?? ($fallback['base_rate_per_km_formatted'] ?? null);

        return [
            'shared_distance_km' => $this->shared_distance_km !== null
                ? round((float) $this->shared_distance_km, 3)
                : ($snapshot['shared_distance_km'] ?? ($fallback['shared_distance_km'] ?? null)),
            'driver_route_distance_km' => $this->driver_route_distance_km !== null
                ? round((float) $this->driver_route_distance_km, 3)
                : ($snapshot['driver_route_distance_km'] ?? ($fallback['driver_route_distance_km'] ?? null)),
            'distance_source' => $snapshot['distance_source'] ?? ($fallback['distance_source'] ?? 'osrm'),
            'base_rate_per_km_formatted' => $baseRateFormatted,
            'service_fee_percent' => round(
                (float) ($snapshot['service_fee_percent'] ?? ($fallback['service_fee_percent'] ?? config('wego.pricing.service_fee_percent', 12.0))),
                2
            ),
            'minimum_contribution_brl' => round(
                (float) ($snapshot['minimum_contribution_brl'] ?? ($fallback['minimum_contribution_brl'] ?? config('wego.pricing.minimum_contribution_brl', 2.50))),
                2
            ),
            'minimum_applied' => (bool) ($snapshot['minimum_applied'] ?? ($fallback['minimum_applied'] ?? false)),
            'base_contribution_brl' => round((float) $baseContribution, 2),
            'service_fee_brl' => round((float) $serviceFee, 2),
            'total_passenger_brl' => round((float) $totalPassenger, 2),
            'driver_receives_brl' => round((float) $baseContribution, 2),
            'app_receives_brl' => round((float) $serviceFee, 2),
            'refund_amount_brl' => round((float) ($this->refund_amount_brl ?? 0.0), 2),
            'refund_status' => $this->refund_status ?? 'none',
        ];
    }
}
