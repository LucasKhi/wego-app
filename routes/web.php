<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewReportController;
use App\Http\Controllers\RideScheduleController;
use App\Http\Controllers\RoutineController;
use App\Support\AppRoutes;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get(AppRoutes::WELCOME, function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has(AppRoutes::NAME_LOGIN),
        'canRegister' => Route::has(AppRoutes::NAME_REGISTER),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name(AppRoutes::NAME_WELCOME);

Route::get(AppRoutes::DESIGN_SYSTEM, function () {
    return Inertia::render('DesignSystem/Showcase');
})->name(AppRoutes::NAME_DESIGN_SYSTEM);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get(AppRoutes::DASHBOARD, function () {
        return redirect()->route(AppRoutes::NAME_ROUTINES_INDEX);
    })->name(AppRoutes::NAME_DASHBOARD);

    // Rotinas recorrentes
    Route::get(AppRoutes::ROUTINES_INDEX, [RoutineController::class, 'index'])
        ->name(AppRoutes::NAME_ROUTINES_INDEX);
    Route::post(AppRoutes::ROUTINES_STORE, [RoutineController::class, 'store'])
        ->name(AppRoutes::NAME_ROUTINES_STORE);
    Route::patch(AppRoutes::ROUTINES_UPDATE, [RoutineController::class, 'update'])
        ->name(AppRoutes::NAME_ROUTINES_UPDATE);
    Route::patch(AppRoutes::ROUTINES_TOGGLE, [RoutineController::class, 'toggleActive'])
        ->name(AppRoutes::NAME_ROUTINES_TOGGLE);
    Route::delete(AppRoutes::ROUTINES_DESTROY, [RoutineController::class, 'destroy'])
        ->name(AppRoutes::NAME_ROUTINES_DESTROY);

    // Compatibilidades e solicitações de carona
    Route::get(AppRoutes::MATCHES_INDEX, [MatchController::class, 'index'])
        ->name(AppRoutes::NAME_MATCHES_INDEX);
    Route::get(AppRoutes::MATCHES_PREVIEW, [MatchController::class, 'preview'])
        ->name(AppRoutes::NAME_MATCHES_PREVIEW);
    Route::get(AppRoutes::MATCHES_SHOW, [MatchController::class, 'show'])
        ->name(AppRoutes::NAME_MATCHES_SHOW);
    Route::post(AppRoutes::RIDE_REQUESTS_STORE, [MatchController::class, 'storeRequest'])
        ->name(AppRoutes::NAME_RIDE_REQUESTS_STORE);
    Route::post(AppRoutes::RIDE_REQUESTS_IMMEDIATE, [MatchController::class, 'storeImmediateRequest'])
        ->name(AppRoutes::NAME_RIDE_REQUESTS_IMMEDIATE);
    Route::get(AppRoutes::RIDE_REQUESTS_SHOW, [RideScheduleController::class, 'showRequest'])
        ->name(AppRoutes::NAME_RIDE_REQUESTS_SHOW);
    Route::post(AppRoutes::RIDE_REQUESTS_RESPOND, [MatchController::class, 'respond'])
        ->name(AppRoutes::NAME_RIDE_REQUESTS_RESPOND);

    // Agenda de caronas e viagens recorrentes
    Route::get(AppRoutes::RIDES_INDEX, [RideScheduleController::class, 'index'])
        ->name(AppRoutes::NAME_RIDES_INDEX);
    Route::get(AppRoutes::RIDE_TRIPS_SHOW, [RideScheduleController::class, 'showTrip'])
        ->name(AppRoutes::NAME_RIDE_TRIPS_SHOW);
    Route::post(AppRoutes::RIDE_TRIPS_CONFIRM, [RideScheduleController::class, 'confirmTrip'])
        ->name(AppRoutes::NAME_RIDE_TRIPS_CONFIRM);
    Route::post(AppRoutes::RIDE_TRIPS_ARRIVE, [RideScheduleController::class, 'markArrived'])
        ->name(AppRoutes::NAME_RIDE_TRIPS_ARRIVE);
    Route::post(AppRoutes::RIDE_TRIPS_BOARD, [RideScheduleController::class, 'confirmBoarding'])
        ->name(AppRoutes::NAME_RIDE_TRIPS_BOARD);
    Route::post(AppRoutes::RIDE_TRIPS_CANCEL, [RideScheduleController::class, 'cancelTrip'])
        ->name(AppRoutes::NAME_RIDE_TRIPS_CANCEL);
    Route::post(AppRoutes::RIDE_TRIPS_COMPLETE, [RideScheduleController::class, 'completeTrip'])
        ->name(AppRoutes::NAME_RIDE_TRIPS_COMPLETE);

    // Avaliações e relatos de segurança
    Route::post(AppRoutes::REVIEWS_STORE, [ReviewReportController::class, 'storeReview'])
        ->name(AppRoutes::NAME_REVIEWS_STORE);
    Route::post(AppRoutes::INCIDENTS_STORE, [ReviewReportController::class, 'storeIncident'])
        ->name(AppRoutes::NAME_INCIDENTS_STORE);

    // Perfil
    Route::get(AppRoutes::PROFILE_EDIT, [ProfileController::class, 'edit'])
        ->name(AppRoutes::NAME_PROFILE_EDIT);
    Route::patch(AppRoutes::PROFILE_UPDATE, [ProfileController::class, 'update'])
        ->name(AppRoutes::NAME_PROFILE_UPDATE);
    Route::delete(AppRoutes::PROFILE_DESTROY, [ProfileController::class, 'destroy'])
        ->name(AppRoutes::NAME_PROFILE_DESTROY);
    Route::get(AppRoutes::PROFILE_SETTINGS, [ProfileController::class, 'settings'])
        ->name(AppRoutes::NAME_PROFILE_SETTINGS);
    Route::patch(AppRoutes::PROFILE_PREFERENCES_UPDATE, [ProfileController::class, 'updatePreferences'])
        ->name(AppRoutes::NAME_PROFILE_PREFERENCES_UPDATE);
    Route::get(AppRoutes::PROFILE_ROUTINES, [ProfileController::class, 'routines'])
        ->name(AppRoutes::NAME_PROFILE_ROUTINES);
    Route::get(AppRoutes::PROFILE_HISTORY, [ProfileController::class, 'history'])
        ->name(AppRoutes::NAME_PROFILE_HISTORY);
    Route::get(AppRoutes::PROFILE_HELP, [ProfileController::class, 'help'])
        ->name(AppRoutes::NAME_PROFILE_HELP);
});

Route::middleware(['auth', 'verified', 'role:ADMIN'])->group(function () {
    Route::get(AppRoutes::ADMIN_DASHBOARD, [AdminDashboardController::class, 'index'])
        ->name(AppRoutes::NAME_ADMIN_DASHBOARD);
    Route::patch(AppRoutes::ADMIN_USERS_ROLE, [AdminDashboardController::class, 'updateUserRole'])
        ->name(AppRoutes::NAME_ADMIN_USERS_ROLE);
    Route::patch(AppRoutes::ADMIN_ROUTINES_TOGGLE, [AdminDashboardController::class, 'toggleRoutine'])
        ->name(AppRoutes::NAME_ADMIN_ROUTINES_TOGGLE);
    Route::patch(AppRoutes::ADMIN_PRICING_UPDATE, [AdminDashboardController::class, 'updatePricing'])
        ->name(AppRoutes::NAME_ADMIN_PRICING_UPDATE);
});

require __DIR__.'/auth.php';
