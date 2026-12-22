<?php

use App\Http\Controllers\AffiliateController;
use App\Http\Controllers\AffiliateDashboardController;
use App\Http\Controllers\AffiliateLeadFileController;
use App\Http\Controllers\Researcher\AuthController;
use App\Http\Middleware\EnsureAffiliate;
use App\Http\Middleware\EnsurePrDetails;
use Illuminate\Support\Facades\Route;

// Earn with us: the public page and its email-first registration.
Route::get('/earn-with-us', [AffiliateController::class, 'landing'])->name('affiliate.landing');
Route::get('/earn-with-us/programmes/{programme}', [AffiliateController::class, 'programme'])
    ->where('programme', '[a-z0-9-]+')->name('affiliate.programme');
Route::get('/earn-with-us/programmes/services/{service}', [AffiliateController::class, 'serviceProgramme'])
    ->where('service', '[a-z0-9-]+')->name('affiliate.service-programme');
Route::get('/earn-with-us/join', [AffiliateController::class, 'join'])->name('affiliate.join');
Route::post('/earn-with-us/join/email', [AffiliateController::class, 'checkEmail'])
    ->middleware('throttle:20,1')->name('affiliate.join.email');
Route::post('/earn-with-us/join/connect', [AffiliateController::class, 'connect'])
    ->middleware(['guest', 'throttle:6,1'])->name('affiliate.join.connect');
Route::post('/earn-with-us/join/create', [AffiliateController::class, 'store'])
    ->middleware(['guest', 'throttle:8,1'])->name('affiliate.join.store');
Route::post('/earn-with-us/join/account', [AffiliateController::class, 'joinSignedIn'])
    ->middleware(['auth', 'throttle:8,1'])->name('affiliate.join.account');

// The affiliate dashboard.
/* A lead's uploaded file: for its partner, the programme's owner and administrators. */
Route::get('/affiliate/leads/{lead}/files/{field}', AffiliateLeadFileController::class)
    ->middleware('auth')->whereNumber(['lead', 'field'])->name('affiliate.leads.file');

Route::middleware(['auth', EnsureAffiliate::class])->prefix('affiliate/dashboard')->name('affiliate.')->group(function () {
    // The profile, the password and signing out stay open while PR details are missing.
    Route::get('/profile', [AffiliateDashboardController::class, 'profile'])->name('profile');
    Route::put('/profile', [AffiliateDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::get('/profile/password', [AffiliateDashboardController::class, 'password'])->name('password');
    Route::put('/profile/password', [AffiliateDashboardController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Everything else needs complete PR details first.
    Route::middleware(EnsurePrDetails::class)->group(function () {
        Route::get('/', [AffiliateDashboardController::class, 'index'])->name('dashboard');
        Route::get('/programmes', [AffiliateDashboardController::class, 'programmes'])->name('programmes.index');
        Route::get('/programmes/{programme}', [AffiliateDashboardController::class, 'programme'])
            ->where('programme', '[a-z0-9-]+')->name('programmes.show');
        Route::post('/programmes', [AffiliateDashboardController::class, 'join'])->middleware('throttle:12,1')->name('programmes.join');
        Route::get('/leads', [AffiliateDashboardController::class, 'leads'])->name('leads.index');
        Route::post('/leads', [AffiliateDashboardController::class, 'storeLead'])->middleware('throttle:20,1')->name('leads.store');
        Route::get('/wallet', [AffiliateDashboardController::class, 'wallet'])->name('wallet');
        Route::post('/wallet/withdrawals', [AffiliateDashboardController::class, 'withdraw'])->middleware('throttle:6,1')->name('wallet.withdraw');
    });
});
