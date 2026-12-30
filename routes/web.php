<?php

use App\Enums\IssuanceCategory;
use App\Http\Controllers\Auth\ImisSsoController;
use App\Http\Controllers\Auth\ImisSsoLogoutController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\SessionHeartbeatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IssuanceController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
});

// Not under `guest`: a token from IMIS is a new sign-in that replaces any
// session the browser still holds (see ImisSsoController).
Route::get('/sso', [ImisSsoController::class, 'show'])->middleware('throttle:30,1')->name('sso');
Route::post('/sso', [ImisSsoController::class, 'store'])->middleware('throttle:30,1')->name('sso.store');

// IMIS signs the person out of ROOMS when they sign out of IMIS.
Route::post('/sso/logout', ImisSsoLogoutController::class)->middleware('throttle:60,1')->name('sso.logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    // Idle-timeout keep-alive; account-level like logout, so no module gate.
    Route::post('/session/heartbeat', SessionHeartbeatController::class)->middleware('throttle:30,1')->name('session.heartbeat');

    Route::get('/search', SearchController::class)->middleware('module:search')->name('search');

    // A page per category. Adding goes by category; opening, editing and
    // deleting go by issuance. Writes are for administrators (`edit-records`).
    foreach (IssuanceCategory::cases() as $category) {
        Route::get($category->path(), [IssuanceController::class, 'index'])
            ->defaults('category', $category->slug())
            ->middleware('module:'.$category->moduleKey())
            ->name('issuances.'.$category->slug().'.index');
        Route::post($category->path(), [IssuanceController::class, 'store'])
            ->defaults('category', $category->slug())
            ->middleware('module:'.$category->moduleKey())
            ->name('issuances.'.$category->slug().'.store');
    }

    Route::prefix('issuances')->name('issuances.')->group(function () {
        Route::put('/{issuance}', [IssuanceController::class, 'update'])->whereNumber('issuance')->name('update');
        Route::delete('/{issuance}', [IssuanceController::class, 'destroy'])->whereNumber('issuance')->name('destroy');
        Route::get('/{issuance}/file', [IssuanceController::class, 'file'])->whereNumber('issuance')->name('file');
    });
});
