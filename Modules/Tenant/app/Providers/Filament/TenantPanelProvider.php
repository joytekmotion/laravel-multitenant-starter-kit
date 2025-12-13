<?php

namespace Modules\Tenant\Providers\Filament;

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

class TenantPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->id('tenant')
            ->authGuard('tenant');

        // Conditionally configure based on tenancy mode
        if (config('tenancy.enabled')) {
            // Multi-tenant mode: subdomain routing, root path
            $panel->path('')
                ->domain('{subdomain}.'.config('app.domain', 'saas.test'));
        } else {
            // Single-tenant mode: /app path, no domain restriction, make default
            $panel->path('app')
                ->default();
        }

        return $panel
            ->login(\Modules\Auth\Livewire\Tenant\Login::class)
            ->registration(\Modules\Auth\Livewire\Tenant\Register::class)
            ->colors([
                'primary' => Color::Emerald,
                'danger' => Color::Red,
                'gray' => Color::Zinc,
                'info' => Color::Sky,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ])
            ->darkMode(true)
            ->brandName(config('app.name'))
            ->discoverResources(in: base_path('Modules/Tenant/app/Filament/Resources'), for: 'Modules\\Tenant\\Filament\\Resources')
            ->discoverPages(in: base_path('Modules/Tenant/app/Filament/Pages'), for: 'Modules\\Tenant\\Filament\\Pages')
            ->pages([
                \Modules\Tenant\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: base_path('Modules/Tenant/app/Filament/Widgets'), for: 'Modules\\Tenant\\Filament\\Widgets')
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
