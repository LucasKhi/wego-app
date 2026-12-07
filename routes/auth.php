<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailCodeController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Support\AppRoutes;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get(AppRoutes::REGISTER, [RegisteredUserController::class, 'create'])
        ->name(AppRoutes::NAME_REGISTER);

    Route::post(AppRoutes::REGISTER, [RegisteredUserController::class, 'store']);

    Route::get(AppRoutes::LOGIN, [AuthenticatedSessionController::class, 'create'])
        ->name(AppRoutes::NAME_LOGIN);

    Route::post(AppRoutes::LOGIN, [AuthenticatedSessionController::class, 'store']);

    Route::get(AppRoutes::PASSWORD_REQUEST, [PasswordResetLinkController::class, 'create'])
        ->name(AppRoutes::NAME_PASSWORD_REQUEST);

    Route::post(AppRoutes::PASSWORD_EMAIL, [PasswordResetLinkController::class, 'store'])
        ->name(AppRoutes::NAME_PASSWORD_EMAIL);

    Route::get(AppRoutes::PASSWORD_RESET, [NewPasswordController::class, 'create'])
        ->name(AppRoutes::NAME_PASSWORD_RESET);

    Route::post(AppRoutes::PASSWORD_STORE, [NewPasswordController::class, 'store'])
        ->name(AppRoutes::NAME_PASSWORD_STORE);
});

Route::middleware('auth')->group(function () {
    Route::get(AppRoutes::VERIFICATION_NOTICE, EmailVerificationPromptController::class)
        ->name(AppRoutes::NAME_VERIFICATION_NOTICE);

    Route::post(AppRoutes::VERIFICATION_CODE_VERIFY, VerifyEmailCodeController::class)
        ->middleware('throttle:10,1')
        ->name(AppRoutes::NAME_VERIFICATION_CODE_VERIFY);

    Route::get(AppRoutes::VERIFICATION_VERIFY, VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name(AppRoutes::NAME_VERIFICATION_VERIFY);

    Route::post(AppRoutes::VERIFICATION_SEND, [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name(AppRoutes::NAME_VERIFICATION_SEND);

    Route::get(AppRoutes::PASSWORD_CONFIRM, [ConfirmablePasswordController::class, 'show'])
        ->name(AppRoutes::NAME_PASSWORD_CONFIRM);

    Route::post(AppRoutes::PASSWORD_CONFIRM, [ConfirmablePasswordController::class, 'store']);

    Route::put(AppRoutes::PASSWORD_UPDATE, [PasswordController::class, 'update'])
        ->name(AppRoutes::NAME_PASSWORD_UPDATE);

    Route::post(AppRoutes::LOGOUT, [AuthenticatedSessionController::class, 'destroy'])
        ->name(AppRoutes::NAME_LOGOUT);
});
