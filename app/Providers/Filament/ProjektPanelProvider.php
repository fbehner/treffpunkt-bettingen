<?php

namespace App\Providers\Filament;

use App\Filament\InitialsAvatarProvider;
use App\Http\Controllers\ProjectFileController;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Projektbereich unter /projektteam für das Aufbauprojekt: Aufgaben-Board,
 * Organigramm, Zeitplan (Gantt) und Dateiablage.
 * Zugang mit „Projektteam“ oder „Projektleitung“ (siehe User::PANEL_ROLES);
 * Phasen, Meilensteine und Organigramm ändert nur die Projektleitung.
 */
class ProjektPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('projekt')
            ->path('projektteam')
            ->login(\App\Filament\Auth\Login::class)
            ->passwordReset(\App\Filament\Auth\RequestPasswordReset::class, \App\Filament\Auth\ResetPassword::class)
            ->profile(isSimple: false)
            ->brandName('Treffpunkt · Projektteam')
            ->font('Inter', url: asset('fonts/inter.css'), provider: LocalFontProvider::class)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->viteTheme('resources/css/filament/projekt/theme.css')
            ->colors([
                // Rostrot aus dem Plakat – unterscheidet den Projektbereich von den anderen.
                'primary' => [
                    50 => 'oklch(0.97 0.013 40)',
                    100 => 'oklch(0.94 0.03 40)',
                    200 => 'oklch(0.88 0.06 40)',
                    300 => 'oklch(0.8 0.095 40)',
                    400 => 'oklch(0.7 0.13 40)',
                    500 => 'oklch(0.6 0.14 38)',
                    600 => 'oklch(0.54 0.13 37)',
                    700 => 'oklch(0.47 0.115 36)',
                    800 => 'oklch(0.4 0.095 35)',
                    900 => 'oklch(0.34 0.075 35)',
                    950 => 'oklch(0.24 0.05 35)',
                ],
                'gray' => Color::Stone,
            ])
            ->navigationGroups(['Planung', 'Ablage', 'Struktur'])
            ->discoverResources(in: app_path('Filament/Projekt/Resources'), for: 'App\Filament\Projekt\Resources')
            ->discoverPages(in: app_path('Filament/Projekt/Pages'), for: 'App\Filament\Projekt\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Projekt/Widgets'), for: 'App\Filament\Projekt\Widgets')
            ->authenticatedRoutes(function () {
                Route::get('dateien/{file}/download', [ProjectFileController::class, 'download'])->name('dateien.download');
            })
            ->userMenuItems([
                Action::make('website-admin')
                    ->label('Website-Verwaltung')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->url('/admin')
                    ->visible(fn () => auth()->user()?->canAccessPanel(filament()->getPanel('admin')) ?? false),
                Action::make('backoffice')
                    ->label('Backoffice')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->url('/backoffice')
                    ->visible(fn () => auth()->user()?->canAccessPanel(filament()->getPanel('backoffice')) ?? false),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
