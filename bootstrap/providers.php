<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\AdminPanelProvider::class,
    App\Providers\FortifyServiceProvider::class,
    App\Providers\TenancyServiceProvider::class,
    Modules\SuperAdmin\Providers\Filament\SuperAdminPanelProvider::class,
    Modules\User\Providers\Filament\UserPanelProvider::class,
];
