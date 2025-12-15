<?php

namespace Modules\Tenant\Policies;

use Modules\Tenant\Models\TenantUser;

class RolePolicy extends TenantResourcePolicy
{
    /**
     * The resource name for permission checks.
     */
    protected string $resource = 'roles';

    /**
     * System roles that cannot be deleted.
     */
    protected array $systemRoles = ['admin', 'editor', 'viewer'];

    /**
     * Only admins can manage roles.
     */
    public function before(TenantUser $user, string $ability): ?bool
    {
        if (! $user->hasRole('admin')) {
            return false;
        }

        return null;
    }

    /**
     * Prevent deletion of system roles.
     */
    public function delete(TenantUser $user, $model): bool
    {
        // Cannot delete system roles
        if (in_array($model->name, $this->systemRoles)) {
            return false;
        }

        return parent::delete($user, $model);
    }
}
