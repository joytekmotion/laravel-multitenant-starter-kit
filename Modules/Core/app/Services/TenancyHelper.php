<?php

namespace Modules\Core\Services;

use Modules\Tenant\Models\TenantUser;

class TenancyHelper
{
    /**
     * Check if multi-tenancy is enabled.
     */
    public static function isEnabled(): bool
    {
        return config('tenancy.enabled', true);
    }

    /**
     * Check if running in single-tenant mode.
     */
    public static function isSingleTenant(): bool
    {
        return ! self::isEnabled();
    }

    /**
     * Get the appropriate user model class based on tenancy mode.
     */
    public static function getAppUserModel(): string
    {
        // In both modes, TenantUser is the application user model
        return TenantUser::class;
    }
}
