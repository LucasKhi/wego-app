<?php

use App\Http\Controllers\MatchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewReportController;
use App\Http\Controllers\RideScheduleController;
use App\Http\Controllers\RoutineController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

Route::get('/design-system', function () {
    return Inertia::render('DesignSystem/Showcase');
})->name('design-system');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route('routines.index');
    })->name('dashboard');
});

Route::middleware('auth')->group(function () {
    // Rotinas recorrentes
    Route::get('/routines', [RoutineController::class, 'index'])->name('routines.index');
    Route::get('/routines/create', [RoutineController::class, 'create'])->name('routines.create');
    Route::post('/routines', [RoutineController::class, 'store'])->name('routines.store');
    Route::patch('/routines/{routine}', [RoutineController::class, 'update'])->name('routines.update');
    Route::patch('/routines/{routine}/toggle', [RoutineController::class, 'toggleActive'])->name('routines.toggle');
    Route::delete('/routines/{routine}', [RoutineController::class, 'destroy'])->name('routines.destroy');

    // Compatibilidades e solicitações de carona
    Route::get('/matches', [MatchController::class, 'index'])->name('matches.index');
    Route::get('/matches/{routine}', [MatchController::class, 'show'])->name('matches.show');
    Route::post('/ride-requests', [MatchController::class, 'storeRequest'])->name('ride-requests.store');
    Route::post('/ride-requests/{rideRequest}/respond', [MatchController::class, 'respond'])->name('ride-requests.respond');

    // Agenda de caronas e viagens recorrentes
    Route::get('/rides', [RideScheduleController::class, 'index'])->name('rides.index');
    Route::post('/ride-trips/{rideTrip}/confirm', [RideScheduleController::class, 'confirmTrip'])->name('ride-trips.confirm');
    Route::post('/ride-trips/{rideTrip}/cancel', [RideScheduleController::class, 'cancelTrip'])->name('ride-trips.cancel');
    Route::post('/ride-trips/{rideTrip}/complete', [RideScheduleController::class, 'completeTrip'])->name('ride-trips.complete');

    // Avaliações e relatos de segurança
    Route::post('/reviews', [ReviewReportController::class, 'storeReview'])->name('reviews.store');
    Route::post('/incidents', [ReviewReportController::class, 'storeIncident'])->name('incidents.store');

    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
