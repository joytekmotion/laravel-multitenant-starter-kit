<?php

use Modules\Core\Services\TenancyHelper;
use Modules\Tenant\Models\TenantUser;

test('tenancy helper correctly reports single tenant mode when disabled', function () {
    config(['tenancy.enabled' => false]);

    expect(TenancyHelper::isEnabled())->toBeFalse()
        ->and(TenancyHelper::isSingleTenant())->toBeTrue();
});

test('tenancy helper correctly reports multi tenant mode when enabled', function () {
    config(['tenancy.enabled' => true]);

    expect(TenancyHelper::isEnabled())->toBeTrue()
        ->and(TenancyHelper::isSingleTenant())->toBeFalse();
});

test('tenant user uses central database in single tenant mode', function () {
    config(['tenancy.enabled' => false]);

    $user = new TenantUser;

    expect($user->getConnectionName())->toBe(config('database.default'));
});

test('tenant user uses default connection in multi tenant mode', function () {
    config(['tenancy.enabled' => true]);

    $user = new TenantUser;

    // In multi-tenant mode, should use null (parent default) or tenant connection
    expect($user->getConnectionName())->toBeNull();
});

test('tenancy helper returns tenant user model class', function () {
    expect(TenancyHelper::getAppUserModel())->toBe(TenantUser::class);
});

test('tenant user uses tenant_users table in single tenant mode', function () {
    config(['tenancy.enabled' => false]);

    $user = new TenantUser;

    expect($user->getTable())->toBe('tenant_users');
});

test('tenant user uses users table in multi tenant mode', function () {
    config(['tenancy.enabled' => true]);

    $user = new TenantUser;

    expect($user->getTable())->toBe('users');
});
