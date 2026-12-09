<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $primaryVehicle = $user?->vehicles()->orderBy('id')->first();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'birth_date' => $user->birth_date?->format('Y-m-d'),
                    'gender' => $user->gender?->value,
                    'gender_label' => $user->gender?->label(),
                    'can_use_women_only' => $user->canUseWomenOnlyFilter(),
                    'has_vehicle' => $primaryVehicle !== null,
                    'vehicle' => $primaryVehicle ? [
                        'id' => $primaryVehicle->id,
                        'model' => $primaryVehicle->model,
                        'plate' => $primaryVehicle->plate,
                        'color' => $primaryVehicle->color,
                        'default_seats' => $primaryVehicle->default_seats,
                    ] : null,
                    'role' => $user->role?->value,
                    'role_label' => $user->role?->label(),
                    'is_admin' => $user->isAdmin(),
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'has_verified_email' => $user->hasVerifiedEmail(),
                    'organization_name' => $user->organization_name,
                    'is_verified' => $user->is_verified,
                    'rating_avg' => $user->rating_avg,
                    'trips_count' => $user->trips_count,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
