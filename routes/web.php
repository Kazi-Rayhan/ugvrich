<?php

use App\Http\Controllers\Admin\IdeaSubmissionExportController;
use App\Http\Controllers\InnovationExpertApplicationController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\SalesPrintController;
use App\Http\Controllers\Admin\SignatureImageController;
use App\Http\Middleware\SetLocale;
use App\Mail\IdeaSelectionNotice;
use Illuminate\Support\Facades\Mail;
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

Route::middleware('auth')->get('/admin/innovation-expert-proof/{application}/{index}', [InnovationExpertApplicationController::class, 'proof'])
    ->whereNumber('index')->name('admin.innovation-expert-proof');

Route::middleware('auth')->get('/admin/idea-submissions/{idea}/attachments/{index}', [\App\Http\Controllers\IdeaSubmissionController::class, 'attachment'])
    ->where('index', '[0-4]|letter')->name('admin.ideas.attachment');

Route::middleware('auth')->get('/admin/signatures/{signature}/image', SignatureImageController::class)
    ->name('admin.signatures.image');

Route::prefix('en')->name('en.')->group(function () {
    Route::get('/impersonate', [ImpersonationController::class, 'stop'])->name('impersonate.stop');
});

Route::get('test/email',function () {
    $submission = \App\Models\IdeaSubmission::find(91);
    Mail::to('mfuad.muib99@gmail.com')->send(new IdeaSelectionNotice($submission));
});
