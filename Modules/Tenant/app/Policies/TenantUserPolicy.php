<?php

namespace Modules\Tenant\Policies;

use Modules\Tenant\Models\TenantUser;

class TenantUserPolicy extends TenantResourcePolicy
{
    /**
     * The resource name for permission checks.
     */
    protected string $resource = 'users';

    /**
     * Users cannot delete themselves.
     */
    public function delete(TenantUser $user, $model): bool
    {
        // Users cannot delete themselves
        if ($user->id === $model->id) {
            return false;
        }

        return parent::delete($user, $model);
    }
}
