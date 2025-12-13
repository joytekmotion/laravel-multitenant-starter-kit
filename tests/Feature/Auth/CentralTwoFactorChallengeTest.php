<?php

use Laravel\Fortify\Features;
use Modules\User\Models\User;

beforeEach(function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }
});

test('central user can be created with two factor authentication', function () {
    $user = User::factory()->withTwoFactor()->create();

    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->two_factor_recovery_codes)->not->toBeNull()
        ->and($user->two_factor_confirmed_at)->not->toBeNull();
});

test('central user can be created without two factor authentication', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull();
});

test('central user has two factor authenticatable trait', function () {
    $user = User::factory()->create();

    expect(method_exists($user, 'twoFactorQrCodeSvg'))->toBeTrue()
        ->and(method_exists($user, 'recoveryCodes'))->toBeTrue()
        ->and(method_exists($user, 'twoFactorQrCodeUrl'))->toBeTrue()
        ->and(method_exists($user, 'hasEnabledTwoFactorAuthentication'))->toBeTrue();
});
