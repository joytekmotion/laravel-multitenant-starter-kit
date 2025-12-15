<?php

use Modules\Tenant\Models\TenantUser;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

beforeEach(function () {
    // Clean up any leftover tenant database files before each test
    $files = glob(database_path('tenant_*'));
    foreach ($files as $file) {
        if (is_file($file) && ! in_array(basename($file), ['tenant_template.sqlite', 'tenant_template.hash'])) {
            @unlink($file);
        }
    }

    // Create tenant and initialize tenancy
    $this->tenant = createTenantWithDomain('api-test-'.uniqid());
    tenancy()->initialize($this->tenant);

    // Disable tenancy middleware since we're initializing manually
    $this->withoutMiddleware([
        InitializeTenancyByDomainOrSubdomain::class,
        PreventAccessFromCentralDomains::class,
    ]);
});

afterEach(function () {
    // End tenancy and cleanup
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    if (isset($this->tenant)) {
        cleanupTenant($this->tenant);
    }
});

test('tenant user can login via api and receive token', function () {
    $user = TenantUser::factory()->create();

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'success',
            'data' => [
                'user',
                'token',
            ],
            'message',
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Login successful',
        ]);

    expect($response->json('data.token'))->not->toBeEmpty();
});

test('tenant user cannot login with invalid credentials', function () {
    $user = TenantUser::factory()->create();

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('tenant user can get authenticated user via api', function () {
    $user = TenantUser::factory()->create();
    $token = $user->createToken('test-device')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/user');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'email' => $user->email,
            ],
        ]);
});

test('tenant user can logout via api', function () {
    $user = TenantUser::factory()->create();
    $token = $user->createToken('test-device')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/auth/logout');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);

    // Verify token is deleted
    expect($user->tokens()->count())->toBe(0);
});

test('tenant user can get their profile via api', function () {
    $user = TenantUser::factory()->create();
    $token = $user->createToken('test-device')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/me');

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);
});
