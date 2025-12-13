<?php

namespace Modules\User\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class UserPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        // In single-tenant mode, disable User Panel (tenant management not needed)
        if (! config('tenancy.enabled')) {
            return $panel
                ->id('user')
                ->path('user-disabled')
                ->authGuard('web');
        }

        // Multi-tenant mode: existing configuration
        return $panel
            ->default()
            ->id('user')
            ->path('app')
            ->domain(config('app.domain', 'saas.test'))
            ->authGuard('web')
            ->login(\Modules\Auth\Livewire\Central\Login::class)
            ->registration(false)
            ->colors([
                'primary' => Color::Blue,
                'danger' => Color::Red,
                'gray' => Color::Zinc,
                'info' => Color::Sky,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ])
            ->darkMode(true)
            ->brandName(config('app.name'))
            ->discoverResources(in: base_path('Modules/User/app/Filament/Resources'), for: 'Modules\\User\\Filament\\Resources')
            ->discoverPages(in: base_path('Modules/User/app/Filament/Pages'), for: 'Modules\\User\\Filament\\Pages')
            ->pages([
                \Modules\User\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: base_path('Modules/User/app/Filament/Widgets'), for: 'Modules\\User\\Filament\\Widgets')
            ->widgets([
                AccountWidget::class,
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
            ])
            ->databaseNotifications()
            ->sidebarCollapsibleOnDesktop();
    }
}
