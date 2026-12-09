<?php

use App\Http\Controllers\Admin\IdeaSubmissionExportController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\SalesPrintController;
use App\Http\Controllers\Admin\SendIdeaOwnerMessageController;
use App\Http\Controllers\Admin\SignatureImageController;
use App\Http\Controllers\Admin\UpdateIdeaBudgetRowController;
use App\Http\Controllers\Admin\UpdateIdeaOwnerShareController;
use App\Http\Controllers\ConsultancyExpertController;
use App\Http\Controllers\IdeaSubmissionController;
use App\Http\Middleware\SetLocale;
use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\InnovatorWelcome;
use Illuminate\Support\Facades\Route;

// Bangla is the site's own language and answers at the root.
Route::middleware(SetLocale::class)->group(base_path('routes/public.php'));

// English is the same site, one segment deeper.
Route::prefix('en')->name('en.')->middleware(SetLocale::class)->group(base_path('routes/public.php'));

// The Researcher Portal: signed-in, and registered under both language roots,
// so its pages can be localised and the route check used by tests still sees a
// complete public site. The root copy is the real application route.
Route::middleware(SetLocale::class)->group(base_path('routes/researcher.php'));
Route::prefix('en')->name('en.')->middleware(SetLocale::class)->group(base_path('routes/researcher.php'));

// The innovator dashboard, registered the same way.
Route::middleware(SetLocale::class)->group(base_path('routes/innovator.php'));
Route::prefix('en')->name('en.')->middleware(SetLocale::class)->group(base_path('routes/innovator.php'));

Route::middleware(SetLocale::class)->group(base_path('routes/consultancy.php'));
Route::prefix('en')->name('en.')->middleware(SetLocale::class)->group(base_path('routes/consultancy.php'));

Route::middleware(SetLocale::class)->group(base_path('routes/client.php'));
Route::prefix('en')->name('en.')->middleware(SetLocale::class)->group(base_path('routes/client.php'));

/* Signing in as another account.
   Outside the admin panel on purpose: while signed in as a researcher the panel
   is closed, and the way back has to stay open. */
Route::middleware('auth')->group(function () {
    Route::get('/impersonate/{user}', [ImpersonationController::class, 'start'])->name('impersonate.start');
});
Route::get('/impersonate', [ImpersonationController::class, 'stop'])->name('impersonate.stop');

// Printable proposals and orders, opened from the admin panel.
Route::middleware('auth')->prefix('admin/print')->name('sales.')->group(function () {
    Route::get('/proposals/{proposal}', [SalesPrintController::class, 'proposal'])->name('proposals.print');
    Route::get('/orders/{order}', [SalesPrintController::class, 'order'])->name('orders.print');
    Route::get('/orders/{order}/invoice', [SalesPrintController::class, 'invoice'])->name('orders.invoice');
    Route::get('/work-orders/{workOrder}', [SalesPrintController::class, 'workOrder'])->name('work-orders.print');
});

// "Export PDF" on the idea submissions list.
Route::middleware('auth')->get('/admin/export/idea-submissions', IdeaSubmissionExportController::class)
    ->name('exports.idea-submissions');

Route::middleware(['auth', 'can:viewAny,'.IdeaSubmission::class, 'can:create,'.IdeaSubmission::class])
    ->prefix('admin/idea-submissions/create')->name('admin.ideas.create.')->group(function () {
        Route::get('/team', [IdeaSubmissionController::class, 'adminTeam'])->name('team');
        Route::post('/team', [IdeaSubmissionController::class, 'saveAdminTeam'])->middleware('throttle:10,1')->name('team.store');
        Route::get('/proposal', [IdeaSubmissionController::class, 'adminCreate'])->name('proposal');
        Route::post('/proposal', [IdeaSubmissionController::class, 'adminStore'])->middleware('throttle:10,1')->name('store');
    });

Route::middleware('auth')->get('/admin/idea-submissions/{idea}/attachments/{index}', [\App\Http\Controllers\IdeaSubmissionController::class, 'attachment'])
    ->where('index', '[0-4]|letter')->name('admin.ideas.attachment');

Route::middleware('auth')->post('/admin/idea-submissions/{idea}/budget/{index}', UpdateIdeaBudgetRowController::class)
    ->whereNumber(['idea', 'index'])->name('admin.ideas.budget.update');

Route::middleware('auth')->put('/admin/idea-submissions/{idea}/owner-share', UpdateIdeaOwnerShareController::class)
    ->whereNumber('idea')->name('admin.ideas.owner-share.update');

Route::middleware(['auth', 'throttle:10,1'])->post('/admin/idea-submissions/{idea}/contact', SendIdeaOwnerMessageController::class)
    ->whereNumber('idea')->name('admin.ideas.contact');

Route::middleware('auth')->post('/admin/idea-submissions/{idea}/timeline/{index}', \App\Http\Controllers\Admin\UpdateIdeaTimelinePhaseController::class)
    ->whereNumber(['idea', 'index'])->name('admin.ideas.timeline.update');

Route::middleware('auth')->post('/admin/idea-submissions/{idea}/timeline/verify', \App\Http\Controllers\Admin\VerifyIdeaTimelineController::class)
    ->whereNumber('idea')->name('admin.ideas.timeline.verify');

Route::middleware('auth')->get('/admin/idea-submissions/{idea}/agreement', [\App\Http\Controllers\Admin\IdeaAgreementController::class, 'show'])
    ->whereNumber('idea')->name('admin.ideas.agreement.print');

Route::middleware('auth')->post('/admin/idea-submissions/{idea}/timeline/start', [\App\Http\Controllers\Admin\IdeaAgreementController::class, 'moveToProjectPhases'])
    ->whereNumber('idea')->name('admin.ideas.phases.move');

Route::middleware('auth')->post('/admin/idea-submissions/{idea}/agreement/signed', [\App\Http\Controllers\Admin\IdeaAgreementController::class, 'recordSigned'])
    ->whereNumber('idea')->name('admin.ideas.agreement.signed');

Route::middleware('auth')->get('/admin/signatures/{signature}/image', SignatureImageController::class)
    ->name('admin.signatures.image');

Route::middleware('auth')->get('/admin/experts/{expert:id}/agreement', [ConsultancyExpertController::class, 'printAdminContract'])
    ->whereNumber('expert')->name('admin.experts.agreement');

Route::prefix('en')->name('en.')->group(function () {
    Route::get('/impersonate', [ImpersonationController::class, 'stop'])->name('impersonate.stop');
});

Route::get('/test/email', function () {
    app()->setLocale(request()->query('lang') === 'bn' ? 'bn' : 'en');

    return (new InnovatorWelcome)->toMail(new User(['name' => 'Sample Innovator']))->render()->toHtml();
})->name('test.email');
