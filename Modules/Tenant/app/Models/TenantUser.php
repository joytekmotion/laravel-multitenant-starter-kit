<?php

namespace Modules\Tenant\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Core\Traits\HasInitials;
use Spatie\Activitylog\Traits\CausesActivity;
use Spatie\Permission\Traits\HasRoles;

class TenantUser extends Authenticatable
{
    use CausesActivity, HasApiTokens, HasFactory, HasInitials, HasRoles, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function newFactory()
    {
        return \Modules\Tenant\Database\Factories\TenantUserFactory::new();
    }

    /**
     * Get the table associated with the model.
     *
     * In single-tenant mode, uses 'tenant_users' table in central database
     * to avoid conflict with central 'users' table (for User model).
     * In multi-tenant mode, uses 'users' table in tenant database.
     */
    public function getTable(): string
    {
        if (! config('tenancy.enabled')) {
            return 'tenant_users';
        }

        return 'users';
    }

    /**
     * Get the database connection for the model.
     *
     * In single-tenant mode, uses the central database connection
     * to avoid tenant database initialization.
     * In multi-tenant mode, defers to parent implementation which
     * uses the tenant-specific connection when tenancy is bootstrapped.
     */
    public function getConnectionName(): ?string
    {
        if (! config('tenancy.enabled')) {
            return config('database.default');
        }

        return parent::getConnectionName();
    }

    /**
     * Check if user is a tenant admin.
     */
    public function isTenantAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user can perform an action on a resource.
     */
    public function canPerform(string $action, string $resource): bool
    {
        return $this->hasPermissionTo("{$resource}.{$action}");
    }
}
