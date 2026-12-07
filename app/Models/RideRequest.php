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
}
