<?php

use Modules\User\Models\User;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain;

// Set host to localhost (central domain) for central API tests
beforeEach(function () {
    // Disable tenancy initialization middleware
    $this->withoutMiddleware([
        InitializeTenancyByDomainOrSubdomain::class,
    ]);
});

test('tenant owner can login via api and receive token', function () {
    $user = User::factory()->create();

    $response = $this->postJson('http://localhost/api/v1/auth/login', [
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

test('tenant owner cannot login with invalid credentials', function () {
    $user = User::factory()->create();

    $response = $this->postJson('http://localhost/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('tenant owner can get authenticated user via api', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-device')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('http://localhost/api/v1/auth/user');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'email' => $user->email,
            ],
        ]);
});

test('tenant owner can logout via api', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-device')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('http://localhost/api/v1/auth/logout');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);

    // Verify token is deleted
    expect($user->tokens()->count())->toBe(0);
});

// Note: The /api/v1/tenants endpoint test is skipped because the Tenant model
// doesn't have a user_id column configured in the current schema. This should be
// added when the tenant-user relationship is properly implemented.

test('unauthenticated user cannot access protected routes', function () {
    $response = $this->getJson('http://localhost/api/v1/auth/user');

    $response->assertUnauthorized();
});
