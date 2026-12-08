<?php

namespace App\Services;

use App\Models\Routine;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class RoadRoutingService
{
    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * Computes real road distance in kilometers using OSRM with 24h cache
     * and calibrated road-factor fallback (never pure straight-line distance).
     *
     * @return array{distance_km: float, duration_minutes: int, source: 'osrm'|'road_estimated_fallback'}
     */
    public function roadDistanceKm(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng
    ): array {
        $cacheKey = sprintf(
            'wego:routing:osrm:v1:%.4f,%.4f:%.4f,%.4f',
            $fromLat,
            $fromLng,
            $toLat,
            $toLng
        );

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['distance_km'], $cached['duration_minutes'], $cached['source'])) {
            return $cached;
        }

        $baseUrl = rtrim((string) config('wego.routing.osrm_base_url', 'https://router.project-osrm.org'), '/');
        $timeout = max(1, (int) config('wego.routing.timeout_seconds', 4));

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get("{$baseUrl}/route/v1/driving/{$fromLng},{$fromLat};{$toLng},{$toLat}", [
                    'overview' => 'false',
                ]);

            if ($response->successful()) {
                $route = $response->json('routes.0');
                if (is_array($route) && isset($route['distance']) && is_numeric($route['distance'])) {
                    $distanceKm = round(max(0.0, ((float) $route['distance']) / 1000.0), 3);
                    $durationMinutes = max(1, (int) round(((float) ($route['duration'] ?? 0)) / 60.0));

                    $result = [
                        'distance_km' => $distanceKm,
                        'duration_minutes' => $durationMinutes,
                        'source' => 'osrm',
                    ];

                    Cache::put($cacheKey, $result, now()->addHours(24));

                    return $result;
                }
            }
        } catch (Throwable) {
            // Fall through to calibrated road-distance fallback
        }

        $haversine = $this->haversineKm($fromLat, $fromLng, $toLat, $toLng);
        $fallbackFactor = (float) config('wego.routing.fallback_road_factor', 1.25);
        $estimatedKm = round(max(0.5, $haversine * $fallbackFactor), 3);
        $estimatedMinutes = max(2, (int) round(($estimatedKm / 28.0) * 60.0));

        return [
            'distance_km' => $estimatedKm,
            'duration_minutes' => $estimatedMinutes,
            'source' => 'road_estimated_fallback',
        ];
    }

    /**
     * Retrieves the simplified road polyline for a route via OSRM (cached 24h)
     * with an interpolated 16-point fallback when OSRM is unavailable.
     *
     * @return array{
     *     points: list<array{lat: float, lng: float}>,
     *     distance_km: float,
     *     source: 'osrm'|'interpolated_fallback'
     * }
     */
    public function routePolyline(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng
    ): array {
        $cacheKey = sprintf(
            'wego:routing:polyline:v1:%.4f,%.4f:%.4f,%.4f',
            $fromLat,
            $fromLng,
            $toLat,
            $toLng
        );

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['points'], $cached['distance_km'], $cached['source'])) {
            return $cached;
        }

        $baseUrl = rtrim((string) config('wego.routing.osrm_base_url', 'https://router.project-osrm.org'), '/');
        $timeout = max(1, (int) config('wego.routing.timeout_seconds', 4));

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get("{$baseUrl}/route/v1/driving/{$fromLng},{$fromLat};{$toLng},{$toLat}", [
                    'overview' => 'simplified',
                    'geometries' => 'geojson',
                ]);

            if ($response->successful()) {
                $route = $response->json('routes.0');
                $coords = $route['geometry']['coordinates'] ?? null;

                if (is_array($coords) && count($coords) >= 2) {
                    $points = [];
                    foreach ($coords as $coord) {
                        if (is_array($coord) && count($coord) >= 2) {
                            $points[] = [
                                'lat' => (float) $coord[1],
                                'lng' => (float) $coord[0],
                            ];
                        }
                    }

                    if (count($points) >= 2) {
                        $distanceKm = isset($route['distance']) && is_numeric($route['distance'])
                            ? round(max(0.0, ((float) $route['distance']) / 1000.0), 3)
                            : round(max(0.5, $this->haversineKm($fromLat, $fromLng, $toLat, $toLng) * (float) config('wego.routing.fallback_road_factor', 1.25)), 3);

                        $result = [
                            'points' => $points,
                            'distance_km' => $distanceKm,
                            'source' => 'osrm',
                        ];

                        Cache::put($cacheKey, $result, now()->addHours(24));

                        return $result;
                    }
                }
            }
        } catch (Throwable) {
            // Fall through to 16-point interpolated fallback
        }

        $points = [];
        $steps = 15;
        for ($i = 0; $i <= $steps; $i++) {
            $t = $i / $steps;
            $points[] = [
                'lat' => round($fromLat + ($t * ($toLat - $fromLat)), 6),
                'lng' => round($fromLng + ($t * ($toLng - $fromLng)), 6),
            ];
        }

        $fallbackFactor = (float) config('wego.routing.fallback_road_factor', 1.25);
        $distanceKm = round(max(0.5, $this->haversineKm($fromLat, $fromLng, $toLat, $toLng) * $fallbackFactor), 3);

        return [
            'points' => $points,
            'distance_km' => $distanceKm,
            'source' => 'interpolated_fallback',
        ];
    }

    /**
     * Projects a geographic point onto the closest segment of a polyline
     * using local equirectangular scaling and computes accumulated progress along the route.
     *
     * @param  list<array{lat: float, lng: float}>  $polylinePoints
     * @return array{
     *     distance_km: float,
     *     progress_km: float,
     *     projected_lat: float,
     *     projected_lng: float
     * }
     */
    public function projectPointOntoPolyline(
        float $pointLat,
        float $pointLng,
        array $polylinePoints
    ): array {
        $count = count($polylinePoints);
        if ($count === 0) {
            return [
                'distance_km' => 0.0,
                'progress_km' => 0.0,
                'projected_lat' => round($pointLat, 6),
                'projected_lng' => round($pointLng, 6),
            ];
        }

        if ($count === 1) {
            $only = $polylinePoints[0];

            return [
                'distance_km' => round($this->haversineKm($pointLat, $pointLng, $only['lat'], $only['lng']), 2),
                'progress_km' => 0.0,
                'projected_lat' => round($only['lat'], 6),
                'projected_lng' => round($only['lng'], 6),
            ];
        }

        $cosLat = max(0.01, cos(deg2rad($pointLat)));
        $px = $pointLng * $cosLat;
        $py = $pointLat;

        $accumulatedKm = 0.0;
        $bestDistanceKm = INF;
        $bestProgressKm = 0.0;
        $bestLat = $polylinePoints[0]['lat'];
        $bestLng = $polylinePoints[0]['lng'];

        for ($i = 0; $i < $count - 1; $i++) {
            $a = $polylinePoints[$i];
            $b = $polylinePoints[$i + 1];

            $segKm = $this->haversineKm($a['lat'], $a['lng'], $b['lat'], $b['lng']);

            $ax = $a['lng'] * $cosLat;
            $ay = $a['lat'];
            $bx = $b['lng'] * $cosLat;
            $by = $b['lat'];

            $dx = $bx - $ax;
            $dy = $by - $ay;
            $lenSq = ($dx * $dx) + ($dy * $dy);

            $t = $lenSq > 0.0
                ? max(0.0, min(1.0, ((($px - $ax) * $dx) + (($py - $ay) * $dy)) / $lenSq))
                : 0.0;

            $projLat = $a['lat'] + ($t * ($b['lat'] - $a['lat']));
            $projLng = $a['lng'] + ($t * ($b['lng'] - $a['lng']));
            $distKm = $this->haversineKm($pointLat, $pointLng, $projLat, $projLng);

            if ($distKm < $bestDistanceKm) {
                $bestDistanceKm = $distKm;
                $bestProgressKm = $accumulatedKm + ($t * $segKm);
                $bestLat = $projLat;
                $bestLng = $projLng;
            }

            $accumulatedKm += $segKm;
        }

        return [
            'distance_km' => round($bestDistanceKm, 2),
            'progress_km' => round($bestProgressKm, 3),
            'projected_lat' => round($bestLat, 6),
            'projected_lng' => round($bestLng, 6),
        ];
    }

    /**
     * Evaluates whether a passenger's pickup and dropoff fall within the driver's route corridor
     * (along the entire trajectory) and in the same travel direction.
     *
     * @return array{
     *     compatible: bool,
     *     pickup_detour_km: float,
     *     dropoff_detour_km: float,
     *     pickup_progress_km: float,
     *     dropoff_progress_km: float,
     *     direction_valid: bool,
     *     driver_route_distance_km: float,
     *     suggested_meeting_lat: float,
     *     suggested_meeting_lng: float
     * }
     */
    public function evaluateCorridor(
        Routine $driverRoutine,
        float $pickupLat,
        float $pickupLng,
        float $dropoffLat,
        float $dropoffLng,
        float $maxAllowedCorridorKm
    ): array {
        $polyline = $this->routePolyline(
            (float) $driverRoutine->origin_lat,
            (float) $driverRoutine->origin_lng,
            (float) $driverRoutine->destination_lat,
            (float) $driverRoutine->destination_lng,
        );

        $pickupProj = $this->projectPointOntoPolyline($pickupLat, $pickupLng, $polyline['points']);
        $dropoffProj = $this->projectPointOntoPolyline($dropoffLat, $dropoffLng, $polyline['points']);

        $directionValid = $dropoffProj['progress_km'] > ($pickupProj['progress_km'] + 0.1);
        $pickupOk = $pickupProj['distance_km'] <= $maxAllowedCorridorKm;
        $dropoffOk = $dropoffProj['distance_km'] <= $maxAllowedCorridorKm;

        return [
            'compatible' => $pickupOk && $dropoffOk && $directionValid,
            'pickup_detour_km' => $pickupProj['distance_km'],
            'dropoff_detour_km' => $dropoffProj['distance_km'],
            'pickup_progress_km' => $pickupProj['progress_km'],
            'dropoff_progress_km' => $dropoffProj['progress_km'],
            'direction_valid' => $directionValid,
            'driver_route_distance_km' => $polyline['distance_km'],
            'suggested_meeting_lat' => $pickupProj['projected_lat'],
            'suggested_meeting_lng' => $pickupProj['projected_lng'],
        ];
    }

    /**
     * Resolves the passenger's shared road segment validated against the driver's total route.
     * Ensures a passenger is never billed for distance exceeding the driver's actual route.
     *
     * @return array{
     *     shared_distance_km: float,
     *     driver_route_distance_km: float,
     *     duration_minutes: int,
     *     source: 'osrm'|'road_estimated_fallback'
     * }
     */
    public function resolveSharedSegment(
        float $driverOriginLat,
        float $driverOriginLng,
        float $driverDestLat,
        float $driverDestLng,
        float $boardingLat,
        float $boardingLng,
        float $dropoffLat,
        float $dropoffLng
    ): array {
        $driverRoute = $this->roadDistanceKm(
            $driverOriginLat,
            $driverOriginLng,
            $driverDestLat,
            $driverDestLng
        );

        $passengerSegment = $this->roadDistanceKm(
            $boardingLat,
            $boardingLng,
            $dropoffLat,
            $dropoffLng
        );

        $driverDistanceKm = $driverRoute['distance_km'];
        $sharedDistanceKm = $driverDistanceKm > 0.0
            ? round(min($passengerSegment['distance_km'], $driverDistanceKm), 3)
            : $passengerSegment['distance_km'];

        $source = $passengerSegment['source'] === 'osrm'
            ? 'osrm'
            : 'road_estimated_fallback';

        return [
            'shared_distance_km' => $sharedDistanceKm,
            'driver_route_distance_km' => $driverDistanceKm,
            'duration_minutes' => $passengerSegment['duration_minutes'],
            'source' => $source,
        ];
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return self::EARTH_RADIUS_KM * $c;
    }
}
