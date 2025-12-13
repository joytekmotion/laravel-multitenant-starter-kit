<?php

return [
    App\Providers\AppServiceProvider::class,

    // Module providers are auto-registered, but Filament panels need explicit registration
    Modules\SuperAdmin\Providers\Filament\SuperAdminPanelProvider::class,
    Modules\User\Providers\Filament\UserPanelProvider::class,
    Modules\Tenant\Providers\Filament\TenantPanelProvider::class,
];
