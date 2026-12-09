<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Innovations\Pages\CreateInnovation;
use App\Filament\Resources\Innovations\Pages\EditInnovation;
use App\Http\Controllers\Admin\CreateIdeaTeamAccountController;
use App\Http\Controllers\IdeaSubmissionController;
use App\Models\IdeaSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\SetEngagementAdminLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->authenticatedRoutes(function (): void {
                Route::middleware(['can:viewAny,'.IdeaSubmission::class, 'can:create,'.IdeaSubmission::class])
                    ->prefix('idea-submissions/create')->name('resources.idea-submissions.create.')->group(function () {
                        Route::get('/team', [IdeaSubmissionController::class, 'adminTeam'])->name('team');
                        Route::post('/team', [IdeaSubmissionController::class, 'saveAdminTeam'])->middleware('throttle:10,1')->name('team.store');
                        Route::post('/account', CreateIdeaTeamAccountController::class)->middleware(['can:create,'.User::class, 'throttle:10,1'])->name('account');
                        Route::get('/proposal', [IdeaSubmissionController::class, 'adminCreate'])->name('proposal');
                        Route::post('/proposal', [IdeaSubmissionController::class, 'adminStore'])->middleware('throttle:10,1')->name('store');
                    });
            })
            ->databaseNotifications()
            ->path('admin')
            ->login()
            ->brandName('UGV RICH')
            ->brandLogo(fn () => asset('media/logo-mark.png'))
            ->brandLogoHeight('2.75rem')
            ->favicon(fn () => asset('favicon.png'))
            ->colors([
                'primary' => Color::hex('#1f42f5'),
                'success' => Color::hex('#0ec5a4'),
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'gray' => Color::Slate,
            ])
            ->font('Inter')
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            // The left menu is defined in one place, in the order the office works.
            ->navigation((new AdminNavigation)(...))
            // A filter box above it: the menu is long enough that typing beats
            // remembering which group an entry lives in.
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.sidebar-search'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('components.impersonation-return'))
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => app(Vite::class)('resources/js/summernote.js'),
                [CreateInnovation::class, EditInnovation::class],
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([SetEngagementAdminLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
