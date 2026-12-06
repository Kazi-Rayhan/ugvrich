<?php

use App\Http\Controllers\IdeaSubmissionController;
use App\Http\Controllers\Innovator\InnovatorController;
use App\Http\Controllers\Innovator\InnovatorPolicyReviewController;
use App\Http\Controllers\Innovator\InnovatorRegistrationController;
use App\Http\Middleware\EnsureIdeaSubmitter;
use App\Http\Middleware\EnsureInnovator;
use App\Http\Middleware\EnsureInnovatorPolicies;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Innovator dashboard
|--------------------------------------------------------------------------
|
| Loaded the same way as the Researcher Portal (both language roots), so its
| pages read in the visitor's language. Signed-in users can submit an idea
| with their existing account.
*/

Route::prefix('innovator')->name('innovator.')->group(function () {
    Route::get('/register', [InnovatorRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [InnovatorRegistrationController::class, 'store'])->middleware('throttle:8,1')->name('register.store');
    Route::post('/register/supervisor', [InnovatorRegistrationController::class, 'supervise'])
        ->middleware(['auth', 'throttle:8,1'])->name('register.supervisor');
    Route::get('/set-password/{token}', [InnovatorController::class, 'showSetPassword'])->name('password.set');
    Route::post('/set-password', [InnovatorController::class, 'setPassword'])->name('password.update');

    Route::post('/logout', [InnovatorController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(EnsureInnovator::class)->group(function () {
        Route::get('/policies', [InnovatorPolicyReviewController::class, 'show'])->name('policies.show');
        Route::post('/policies', [InnovatorPolicyReviewController::class, 'acknowledge'])
            ->middleware('throttle:10,1')->name('policies.acknowledge');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/ideas/create', [IdeaSubmissionController::class, 'create'])
            ->middleware(EnsureIdeaSubmitter::class)->name('ideas.create');
        Route::get('/ideas/assign-supervisor', [InnovatorController::class, 'showSubmissionSupervisors'])->name('ideas.supervisors');
        Route::post('/ideas/assign-supervisor', [InnovatorController::class, 'selectSubmissionSupervisors'])
            ->middleware('throttle:10,1')->name('ideas.supervisors.store');
    });

    Route::middleware([EnsureInnovator::class, EnsureInnovatorPolicies::class])->group(function () {
        Route::get('/dashboard', [InnovatorController::class, 'dashboard'])->name('dashboard');
        Route::get('/notifications', [InnovatorController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [InnovatorController::class, 'markNotificationsRead'])->name('notifications.read');
        Route::get('/ideas', [InnovatorController::class, 'ideas'])->name('ideas.index');
        Route::get('/ideas/{idea}', [InnovatorController::class, 'showIdea'])->whereNumber('idea')->name('ideas.show');
        Route::put('/ideas/{idea}/timeline', [InnovatorController::class, 'saveTimeline'])->whereNumber('idea')->name('ideas.timeline');
        Route::post('/ideas/{idea}/timeline/confirm', [InnovatorController::class, 'confirmTimeline'])->whereNumber('idea')->name('ideas.timeline.confirm');
        Route::post('/ideas/{idea}/timeline/{phase}/complete', [InnovatorController::class, 'completePhase'])
            ->whereNumber(['idea', 'phase'])->name('ideas.timeline.complete');
        Route::get('/ideas/{idea}/team', [InnovatorController::class, 'showTeam'])->whereNumber('idea')->name('ideas.team.show');
        Route::post('/ideas/{idea}/team', [InnovatorController::class, 'addTeam'])->whereNumber('idea')->middleware('throttle:10,1')->name('ideas.team');
        Route::post('/ideas/{idea}/team/leader', [InnovatorController::class, 'transferLeadership'])
            ->whereNumber('idea')->middleware('throttle:10,1')->name('ideas.team.leader');
        Route::post('/ideas/{idea}/messages', [InnovatorController::class, 'message'])->whereNumber('idea')->middleware('throttle:10,1')->name('ideas.message');
        Route::get('/ideas/{idea}/papers/{paper}', [InnovatorController::class, 'paper'])->whereNumber('idea')->name('ideas.paper');
        Route::get('/profile', [InnovatorController::class, 'profile'])->name('profile');
        Route::patch('/profile', [InnovatorController::class, 'updateProfile'])->name('profile.update');
        Route::get('/security', [InnovatorController::class, 'security'])->name('security');
        Route::put('/security', [InnovatorController::class, 'updatePassword'])->middleware('throttle:6,1')->name('security.update');
    });
});
