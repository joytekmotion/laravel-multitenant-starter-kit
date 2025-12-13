<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Modules\Auth\Livewire\Central\Login;
use Modules\User\Models\User;

test('central login screen can be rendered', function () {
    Livewire::test(Login::class)
        ->assertStatus(200)
        ->assertSee('Sign in');
});

test('tenant owner can authenticate with valid credentials', function () {
    // Create user without 2FA to test direct login
    $user = User::factory()->withoutTwoFactor()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(config('fortify.home'));

    expect(Auth::guard('web')->check())->toBeTrue();
});

test('tenant owner with 2FA is redirected to two factor challenge', function () {
    // Create user with 2FA enabled
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('two-factor.login'));
});

test('tenant owner cannot authenticate with invalid email', function () {
    Livewire::test(Login::class)
        ->set('email', 'nonexistent@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors(['email']);

    expect(Auth::guard('web')->check())->toBeFalse();
});

test('tenant owner cannot authenticate with invalid password', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors(['email']);

    expect(Auth::guard('web')->check())->toBeFalse();
});
