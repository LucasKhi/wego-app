<?php

namespace App\Http\Controllers;

use App\Enums\DayOfWeek;
use App\Enums\TripStatus;
use App\Enums\UserGender;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateUserPreferencesRequest;
use App\Models\RideTrip;
use App\Models\Routine;
use App\Services\PrivacyMaskService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly PrivacyMaskService $privacyMaskService,
    ) {}

    /**
     * Exibe a tela principal de Perfil (C).
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'genderOptions' => UserGender::options(),
            'stats' => [
                'rating_avg' => round((float) ($user->rating_avg ?? 0), 1),
                'trips_count' => (int) ($user->trips_count ?? 0),
                'routines_count' => (int) $user->routines()->count(),
            ],
        ]);
    }

    /**
     * Exibe as Configurações de preferências e gerenciamento da conta (C1).
     */
    public function settings(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Settings', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'genderOptions' => UserGender::options(),
            'preferences' => [
                'notify_rides' => (bool) ($user->notify_rides ?? true),
                'quiet_weekends' => (bool) ($user->quiet_weekends ?? false),
                'hide_photo_until_confirmed' => (bool) ($user->hide_photo_until_confirmed ?? false),
            ],
        ]);
    }

    /**
     * Persiste as preferências de notificação e privacidade do usuário (C1).
     */
    public function updatePreferences(UpdateUserPreferencesRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->forceFill([
            'notify_rides' => (bool) $validated['notify_rides'],
            'quiet_weekends' => (bool) $validated['quiet_weekends'],
            'hide_photo_until_confirmed' => (bool) $validated['hide_photo_until_confirmed'],
        ])->save();

        return back()->with('success', 'Preferências salvas com sucesso.');
    }

    /**
     * Lista todas as rotinas cadastradas do usuário (C2).
     */
    public function routines(Request $request): Response
    {
        $user = $request->user();

        $routines = $user->routines()
            ->with('vehicle')
            ->latest()
            ->get()
            ->map(fn (Routine $routine): array => $this->privacyMaskService->presentRoutine($routine, $user, revealExact: true))
            ->values();

        return Inertia::render('Profile/Routines', [
            'routines' => $routines,
            'dayOptions' => DayOfWeek::options(),
        ]);
    }

    /**
     * Exibe o histórico de caronas concluídas e canceladas do usuário (C3).
     */
    public function history(Request $request): Response
    {
        $user = $request->user();

        $trips = RideTrip::query()
            ->with([
                'rideRequest.driverRoutine.user:id,name',
                'rideRequest.passengerRoutine.user:id,name',
            ])
            ->whereIn('status', [
                TripStatus::COMPLETED->value,
                TripStatus::CANCELLED->value,
            ])
            ->whereHas('rideRequest', function ($query) use ($user): void {
                $query->whereHas('driverRoutine', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('passengerRoutine', fn ($q) => $q->where('user_id', $user->id));
            })
            ->orderByDesc('scheduled_date')
            ->orderByDesc('departure_time')
            ->orderByDesc('id')
            ->get()
            ->map(static function (RideTrip $trip) use ($user): array {
                $rideRequest = $trip->rideRequest;
                $driverRoutine = $rideRequest?->driverRoutine;
                $passengerRoutine = $rideRequest?->passengerRoutine;
                $isDriver = $rideRequest?->isDriver($user) ?? false;

                $counterpartName = $isDriver
                    ? ($passengerRoutine?->user?->name ?? 'Passageiro')
                    : ($driverRoutine?->user?->name ?? 'Motorista');

                $originLabel = $rideRequest?->meeting_point_label
                    ?: $driverRoutine?->origin_label
                    ?: 'Origem não informada';

                $destinationLabel = $rideRequest?->dropoff_label
                    ?: $driverRoutine?->destination_label
                    ?: $passengerRoutine?->destination_label
                    ?: 'Destino não informado';

                $amountBrl = $isDriver
                    ? (float) ($trip->base_contribution_brl ?? $rideRequest?->base_contribution_brl ?? $rideRequest?->estimated_cost_split ?? 0)
                    : (float) ($trip->total_passenger_brl ?? $rideRequest?->total_passenger_brl ?? $rideRequest?->estimated_cost_split ?? 0);

                return [
                    'id' => $trip->id,
                    'scheduled_date' => $trip->scheduled_date?->format('Y-m-d'),
                    'departure_time' => substr((string) $trip->departure_time, 0, 5),
                    'status' => $trip->status->value,
                    'status_label' => $trip->status->label(),
                    'origin_label' => $originLabel,
                    'destination_label' => $destinationLabel,
                    'counterpart_name' => $counterpartName,
                    'amount_brl' => round($amountBrl, 2),
                    'is_driver' => $isDriver,
                ];
            })
            ->values();

        return Inertia::render('Profile/History', [
            'trips' => $trips,
        ]);
    }

    /**
     * Exibe a tela de Ajuda e regras da comunidade (C4).
     */
    public function help(Request $request): Response
    {
        return Inertia::render('Profile/Help');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $userFields = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (array_key_exists('birth_date', $validated)) {
            $userFields['birth_date'] = $validated['birth_date'];
        }

        if (array_key_exists('gender', $validated)) {
            $userFields['gender'] = $validated['gender'];
        }

        $user->fill($userFields);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $vehicleModel = $validated['vehicle_model'] ?? null;
        $vehiclePlate = $validated['vehicle_plate'] ?? null;
        $vehicleColor = $validated['vehicle_color'] ?? null;
        $primaryVehicle = $user->vehicles()->orderBy('id')->first();

        if ($vehicleModel !== null && $vehiclePlate !== null && $vehicleColor !== null) {
            if ($primaryVehicle) {
                $primaryVehicle->update([
                    'model' => $vehicleModel,
                    'plate' => $vehiclePlate,
                    'color' => $vehicleColor,
                ]);
            } else {
                $user->vehicles()->create([
                    'model' => $vehicleModel,
                    'plate' => $vehiclePlate,
                    'color' => $vehicleColor,
                    'default_seats' => 3,
                ]);
            }
        } elseif (
            $vehicleModel === null
            && $vehiclePlate === null
            && $vehicleColor === null
            && $request->boolean('remove_vehicle')
        ) {
            $primaryVehicle?->delete();
        }

        return Redirect::route('profile.edit')->with('success', 'Dados da conta salvos com sucesso.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
