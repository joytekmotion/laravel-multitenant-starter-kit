<?php

namespace Modules\Core\Facades;

use Illuminate\Support\Facades\Facade;
use Modules\Core\Services\TenancyHelper;

/**
 * @method static \Modules\Tenant\Models\TenantUser create(array $attributes)
 * @method static \Modules\Tenant\Models\TenantUser|null find($id)
 * @method static \Illuminate\Database\Eloquent\Builder query()
 *
 * @see \Modules\Tenant\Models\TenantUser
 */
class AppUser extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TenancyHelper::getAppUserModel();
    }
}
