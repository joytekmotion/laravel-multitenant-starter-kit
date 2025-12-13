<?php

use Laravel\Fortify\Features;
use Modules\SuperAdmin\Models\SuperAdmin;

beforeEach(function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }
});

test('super admin can be created with two factor authentication', function () {
    $superAdmin = SuperAdmin::factory()->withTwoFactor()->create();

    expect($superAdmin->two_factor_secret)->not->toBeNull()
        ->and($superAdmin->two_factor_recovery_codes)->not->toBeNull()
        ->and($superAdmin->two_factor_confirmed_at)->not->toBeNull();
});

test('super admin can be created without two factor authentication', function () {
    $superAdmin = SuperAdmin::factory()->withoutTwoFactor()->create();

    expect($superAdmin->two_factor_secret)->toBeNull()
        ->and($superAdmin->two_factor_recovery_codes)->toBeNull()
        ->and($superAdmin->two_factor_confirmed_at)->toBeNull();
});

test('super admin two factor secret is properly encrypted', function () {
    $superAdmin = SuperAdmin::factory()->withTwoFactor()->create();

    // The secret should be decryptable
    $decrypted = decrypt($superAdmin->two_factor_secret);
    expect($decrypted)->toBe('JBSWY3DPEHPK3PXP');
});

test('super admin two factor recovery codes are properly encrypted json', function () {
    $superAdmin = SuperAdmin::factory()->withTwoFactor()->create();

    $decrypted = json_decode(decrypt($superAdmin->two_factor_recovery_codes), true);
    expect($decrypted)->toBeArray()
        ->and(count($decrypted))->toBe(8);
});

test('super admin has two factor authenticatable trait', function () {
    $superAdmin = SuperAdmin::factory()->create();

    expect(method_exists($superAdmin, 'twoFactorQrCodeSvg'))->toBeTrue()
        ->and(method_exists($superAdmin, 'recoveryCodes'))->toBeTrue()
        ->and(method_exists($superAdmin, 'twoFactorQrCodeUrl'))->toBeTrue()
        ->and(method_exists($superAdmin, 'hasEnabledTwoFactorAuthentication'))->toBeTrue();
});
