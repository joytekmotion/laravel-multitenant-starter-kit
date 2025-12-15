<?php

namespace Modules\Tenant\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Tenant\Models\TenantUser;

abstract class TenantResourcePolicy
{
    use HandlesAuthorization;

    /**
     * The resource name for permission checks.
     */
    protected string $resource;

    /**
     * Perform pre-authorization checks.
     */
    public function before(TenantUser $user, string $ability): ?bool
    {
        // Admins can do everything
        if ($user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(TenantUser $user): bool
    {
        return $user->hasPermissionTo("{$this->resource}.view");
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(TenantUser $user, $model): bool
    {
        return $user->hasPermissionTo("{$this->resource}.view");
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(TenantUser $user): bool
    {
        return $user->hasPermissionTo("{$this->resource}.create");
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(TenantUser $user, $model): bool
    {
        return $user->hasPermissionTo("{$this->resource}.update");
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(TenantUser $user, $model): bool
    {
        return $user->hasPermissionTo("{$this->resource}.delete");
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(TenantUser $user, $model): bool
    {
        return $user->hasPermissionTo("{$this->resource}.delete");
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(TenantUser $user, $model): bool
    {
        return $user->hasPermissionTo("{$this->resource}.delete");
    }
}
