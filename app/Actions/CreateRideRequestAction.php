<?php

namespace App\Actions;

use App\Enums\MatchRequestStatus;
use App\Models\RideRequest;
use App\Models\Routine;
use App\Models\User;
use App\Services\CostSplitService;
use App\Services\IdempotencyService;
use App\Services\MatchingService;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class CreateRideRequestAction
{
    public function __construct(
        private readonly MatchingService $matchingService,
        private readonly CostSplitService $costSplitService,
        private readonly IdempotencyService $idempotencyService,
    ) {}

    /**
     * Creates a recurring ride request under MySQL row locks and idempotency protection.
     *
     * @param  array{
     *     driver_routine_id: int,
     *     passenger_routine_id: int,
     *     selected_days: list<string>,
     *     meeting_point_label: string,
     *     meeting_lat: float,
     *     meeting_lng: float
     * }  $data
     * @return array{ride_request: RideRequest, replayed: bool}
     */
    public function execute(User $actor, array $data, ?string $idempotencyKey = null): array
    {
        $driverRoutineId = (int) $data['driver_routine_id'];
        $passengerRoutineId = (int) $data['passenger_routine_id'];
        $selectedDays = array_values(array_unique($data['selected_days']));
        sort($selectedDays);

        $payload = [
            'driver_routine_id' => $driverRoutineId,
            'passenger_routine_id' => $passengerRoutineId,
            'selected_days' => $selectedDays,
            'meeting_point_label' => trim($data['meeting_point_label']),
            'meeting_lat' => round((float) $data['meeting_lat'], 6),
            'meeting_lng' => round((float) $data['meeting_lng'], 6),
        ];

        $result = $this->idempotencyService->execute(
            user: $actor,
            key: $idempotencyKey,
            scope: 'ride_request.create',
            payload: $payload,
            resourceClass: RideRequest::class,
            operation: function () use ($actor, $driverRoutineId, $passengerRoutineId, $selectedDays, $payload): RideRequest {
                // Lock both routines in deterministic ID order to prevent deadlocks
                $routineIds = array_values(array_unique([$driverRoutineId, $passengerRoutineId]));
                sort($routineIds);

                $lockedRoutines = Routine::query()
                    ->whereIn('id', $routineIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                /** @var Routine|null $driverRoutine */
                $driverRoutine = $lockedRoutines->get($driverRoutineId);
                /** @var Routine|null $passengerRoutine */
                $passengerRoutine = $lockedRoutines->get($passengerRoutineId);

                if (! $driverRoutine || ! $passengerRoutine) {
                    throw ValidationException::withMessages([
                        'routine' => 'Uma das rotinas selecionadas não foi encontrada.',
                    ]);
                }

                if ($actor->id !== $driverRoutine->user_id && $actor->id !== $passengerRoutine->user_id) {
                    throw ValidationException::withMessages([
                        'routine' => 'Você só pode solicitar caronas usando uma rotina de sua titularidade.',
                    ]);
                }

                $maxRadius = (float) config('wego.matching.max_radius_km', 15.0);
                $evaluation = $this->matchingService->evaluatePair(
                    driverRoutine: $driverRoutine,
                    passengerRoutine: $passengerRoutine,
                    maxOriginRadiusKm: $maxRadius,
                    maxDestinationRadiusKm: $maxRadius,
                    requestedDays: $selectedDays,
                );

                if (! $evaluation['compatible']) {
                    throw ValidationException::withMessages([
                        'compatibility' => $evaluation['reasons'],
                    ]);
                }

                $alreadyActive = RideRequest::query()
                    ->where('driver_routine_id', $driverRoutine->id)
                    ->where('passenger_routine_id', $passengerRoutine->id)
                    ->whereIn('status', [
                        MatchRequestStatus::PENDING->value,
                        MatchRequestStatus::ACCEPTED->value,
                    ])
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyActive) {
                    throw ValidationException::withMessages([
                        'ride_request' => 'Já existe uma solicitação ativa ou aceita para este par de rotinas.',
                    ]);
                }

                // Official pricing is ALWAYS calculated server-side via RoadRoutingService + CostSplitService
                $dropoffLabel = $passengerRoutine->destination_label;
                $dropoffLat = (float) $passengerRoutine->destination_lat;
                $dropoffLng = (float) $passengerRoutine->destination_lng;

                $costSplit = $this->costSplitService->estimateForPair(
                    driverRoutine: $driverRoutine,
                    passengerRoutine: $passengerRoutine,
                    sharedDays: $selectedDays,
                    boardingLat: $payload['meeting_lat'],
                    boardingLng: $payload['meeting_lng'],
                    dropoffLat: $dropoffLat,
                    dropoffLng: $dropoffLng,
                );

                try {
                    return RideRequest::query()->create([
                        'driver_routine_id' => $driverRoutine->id,
                        'passenger_routine_id' => $passengerRoutine->id,
                        'requested_by_user_id' => $actor->id,
                        'selected_days' => $selectedDays,
                        'meeting_point_label' => $payload['meeting_point_label'],
                        'meeting_lat' => $payload['meeting_lat'],
                        'meeting_lng' => $payload['meeting_lng'],
                        'dropoff_label' => $dropoffLabel,
                        'dropoff_lat' => $dropoffLat,
                        'dropoff_lng' => $dropoffLng,
                        'shared_distance_km' => $costSplit['shared_distance_km'],
                        'driver_route_distance_km' => $costSplit['driver_route_distance_km'],
                        'distance_source' => $costSplit['distance_source'],
                        'base_rate_per_km_brl' => $costSplit['base_rate_per_km_brl'],
                        'service_fee_percent' => $costSplit['service_fee_percent'],
                        'minimum_contribution_brl' => $costSplit['minimum_contribution_brl'],
                        'base_contribution_brl' => $costSplit['base_contribution_brl'],
                        'service_fee_brl' => $costSplit['service_fee_brl'],
                        'total_passenger_brl' => $costSplit['total_passenger_brl'],
                        'pricing_snapshot' => $costSplit,
                        'estimated_cost_split' => $costSplit['total_passenger_brl'],
                        'status' => MatchRequestStatus::PENDING,
                    ]);
                } catch (QueryException $e) {
                    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                        throw ValidationException::withMessages([
                            'ride_request' => 'Já existe uma solicitação ativa para este par de rotinas.',
                        ]);
                    }

                    throw $e;
                }
            }
        );

        return [
            'ride_request' => $result['model'],
            'replayed' => $result['replayed'],
        ];
    }
}
