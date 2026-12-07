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
}
