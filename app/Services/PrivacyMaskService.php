<?php

namespace App\Services;

use App\Enums\MatchRequestStatus;
use App\Models\RideRequest;
use App\Models\Routine;
use App\Models\User;

class PrivacyMaskService
{
    private const EARTH_METERS_PER_DEG_LAT = 111_320.0;

    /**
     * Deterministically masks coordinates within 250m–450m (LGPD privacy-by-default).
     * Deterministic hashing prevents triangulation attacks across repeated requests.
     *
     * @return array{lat: float, lng: float}
     */
    public function maskCoordinates(float $lat, float $lng, string $contextSalt = ''): array
    {
        $minMeters = (float) config('wego.privacy.mask_min_meters', 250);
        $maxMeters = (float) config('wego.privacy.mask_max_meters', 450);

        $hash = hash_hmac(
            'sha256',
            sprintf('%.6f:%.6f:%s', $lat, $lng, $contextSalt),
            (string) config('app.key', 'wego-privacy-salt')
        );

        // Extract two uniform floats in [0, 1) from HMAC bytes
        $angleFraction = hexdec(substr($hash, 0, 8)) / 0xFFFFFFFF;
        $distanceFraction = hexdec(substr($hash, 8, 8)) / 0xFFFFFFFF;

        $angleRad = $angleFraction * 2 * M_PI;
        $distanceMeters = $minMeters + ($distanceFraction * ($maxMeters - $minMeters));

        $deltaLat = ($distanceMeters * cos($angleRad)) / self::EARTH_METERS_PER_DEG_LAT;
        $metersPerDegLng = self::EARTH_METERS_PER_DEG_LAT * max(0.1, cos(deg2rad($lat)));
        $deltaLng = ($distanceMeters * sin($angleRad)) / $metersPerDegLng;

        return [
            'lat' => round($lat + $deltaLat, 5),
            'lng' => round($lng + $deltaLng, 5),
        ];
    }

    /**
     * Removes house/building numbers and complements so only neighborhood/corridor
     * context is visible prior to match acceptance.
     */
    public function maskAddressLabel(string $label): string
    {
        $clean = trim($label);
        if ($clean === '') {
            return 'Região aproximada';
        }

        // Remove explicit street numbers like ", 123", "nº 45", "apto 302", "bloco B"
        $withoutNumbers = preg_replace(
            '/(,?\s*(n[º°]?\.?\s*)?\d+[A-Za-z]?|\b(apto?|bloco|casa|sala|lote|quadra)\s*[\w-]+)/iu',
            '',
            $clean
        ) ?? $clean;

        $parts = array_values(array_filter(
            array_map('trim', explode(',', $withoutNumbers)),
            static fn (string $part): bool => $part !== ''
        ));

        if (count($parts) >= 2) {
            // Keep the last two segments (typically neighborhood + city)
            $region = implode(', ', array_slice($parts, -2));

            return 'Região de '.$region;
        }

        return 'Região de '.($parts[0] ?? $clean);
    }

    /**
     * Masks a phone number before ride confirmation.
     */
    public function maskPhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) < 4) {
            return '••••';
        }

        return '(••) •••••-'.substr($digits, -4);
    }

    /**
     * Determines if the viewer is authorized to see exact coordinates/contact data.
     */
    public function canRevealExact(Routine $routine, User $viewer, ?RideRequest $rideRequest = null): bool
    {
        if ($routine->user_id === $viewer->id) {
            return true;
        }

        if ($rideRequest && $rideRequest->status === MatchRequestStatus::ACCEPTED && $rideRequest->isParticipant($viewer)) {
            return true;
        }

        return RideRequest::query()
            ->where('status', MatchRequestStatus::ACCEPTED->value)
            ->where(function ($query) use ($routine, $viewer): void {
                $query->where(function ($q) use ($routine, $viewer): void {
                    $q->where('driver_routine_id', $routine->id)
                        ->whereHas('passengerRoutine', fn ($pr) => $pr->where('user_id', $viewer->id));
                })->orWhere(function ($q) use ($routine, $viewer): void {
                    $q->where('passenger_routine_id', $routine->id)
                        ->whereHas('driverRoutine', fn ($dr) => $dr->where('user_id', $viewer->id));
                });
            })
            ->exists();
    }

    /**
     * Serializes a Routine applying server-side LGPD privacy masking unless revealed.
     *
     * @return array<string, mixed>
     */
    public function presentRoutine(Routine $routine, User $viewer, bool $revealExact = false): array
    {
        $isOwner = $routine->user_id === $viewer->id;
        $showExact = $isOwner || $revealExact;

        $routine->loadMissing(['user', 'vehicle']);

        return [
            'id' => $routine->id,
            'user_id' => $routine->user_id,
            'title' => $routine->title,
            'role_in_routine' => $routine->role_in_routine->value,
            'role_label' => $routine->role_in_routine->label(),
            'origin_label' => $showExact
                ? $routine->origin_label
                : $this->maskAddressLabel($routine->origin_label),
            'origin_lat' => $showExact ? $routine->origin_lat : $routine->origin_public_lat,
            'origin_lng' => $showExact ? $routine->origin_lng : $routine->origin_public_lng,
            'origin_is_masked' => ! $showExact,
            'destination_label' => $routine->destination_label,
            'destination_lat' => $routine->destination_lat,
            'destination_lng' => $routine->destination_lng,
            'days_of_week' => $routine->days_of_week ?? [],
            'departure_time' => substr((string) $routine->departure_time, 0, 5),
            'time_tolerance_minutes' => $routine->time_tolerance_minutes,
            'detour_radius_km' => (float) ($routine->detour_radius_km ?? 0),
            'seats' => $routine->seats,
            'available_seats' => $routine->availableSeats(),
            'is_active' => $routine->is_active,
            'women_only' => (bool) ($routine->women_only ?? false),
            'user' => $routine->user ? [
                'id' => $routine->user->id,
                'name' => $routine->user->name,
                'organization_name' => $routine->user->organization_name,
                'is_verified' => $routine->user->is_verified,
                'rating_avg' => $routine->user->rating_avg,
                'trips_count' => $routine->user->trips_count,
                'gender' => $routine->user->gender?->value,
                'gender_label' => $routine->user->gender?->label(),
                'phone' => $showExact ? $routine->user->phone : $this->maskPhone($routine->user->phone),
            ] : null,
            'vehicle' => $routine->vehicle ? [
                'id' => $routine->vehicle->id,
                'model' => $routine->vehicle->model,
                'color' => $routine->vehicle->color,
                'plate' => $showExact ? $routine->vehicle->plate : null,
                'default_seats' => $routine->vehicle->default_seats,
            ] : null,
        ];
    }
}
