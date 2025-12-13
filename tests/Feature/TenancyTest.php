<?php

use Modules\Tenant\Models\Tenant;

test('tenant can be created via factory', function () {
    $tenant = Tenant::factory()->make([
        'id' => 'test-company',
        'name' => 'Test Company',
        'slug' => 'test-company',
    ]);

    expect($tenant->id)->toBe('test-company');
    expect($tenant->name)->toBe('Test Company');
    expect($tenant->slug)->toBe('test-company');
    expect($tenant->is_active)->toBeTrue();
    expect($tenant->trial_ends_at)->not->toBeNull();
});

test('tenant model has correct attributes', function () {
    $tenant = new Tenant;
    $tenant->id = 'demo-tenant';
    $tenant->name = 'Demo Tenant';
    $tenant->slug = 'demo-tenant';
    $tenant->is_active = true;
    $tenant->trial_ends_at = now()->addDays(14);
    $tenant->saveQuietly();

    expect($tenant->id)->toBe('demo-tenant');
    expect($tenant->slug)->toBe('demo-tenant');
    expect($tenant->is_active)->toBeTrue();
    expect($tenant->getCustomColumns())->toContain('id', 'name', 'slug', 'is_active', 'trial_ends_at');
});

test('tenant factory generates valid data', function () {
    $tenant = Tenant::factory()->make();

    expect($tenant->id)->not->toBeNull();
    expect($tenant->name)->not->toBeNull();
    expect($tenant->slug)->not->toBeNull();
    expect($tenant->is_active)->toBeTrue();
    expect($tenant->trial_ends_at)->toBeInstanceOf(\Illuminate\Support\Carbon::class);
});

test('tenant custom columns are defined', function () {
    $columns = Tenant::getCustomColumns();

    expect($columns)->toContain('id');
    expect($columns)->toContain('name');
    expect($columns)->toContain('slug');
    expect($columns)->toContain('is_active');
    expect($columns)->toContain('trial_ends_at');
});

test('tenant database name uses correct prefix', function () {
    $tenant = Tenant::factory()->create([
        'id' => 'acme-corp',
        'slug' => 'acme-corp',
    ]);

    $databaseName = $tenant->database()->getName();

    expect($databaseName)->toBe('tenant_acme-corp')
        ->and($databaseName)->toStartWith('tenant_');

    $tenant->delete();
});
