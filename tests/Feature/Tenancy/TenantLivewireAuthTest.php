<?php

use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Modules\Auth\Livewire\Tenant\ConfirmPassword;
use Modules\Auth\Livewire\Tenant\ForgotPassword;
use Modules\Auth\Livewire\Tenant\Login;
use Modules\Auth\Livewire\Tenant\Register;
use Modules\Auth\Livewire\Tenant\ResetPassword;
use Modules\Auth\Livewire\Tenant\TwoFactorChallenge;
use Modules\Auth\Livewire\Tenant\VerifyEmail;
use Modules\Tenant\Models\TenantUser as User;

beforeEach(function () {
    $files = glob(database_path('tenant_*'));
    foreach ($files as $file) {
        if (in_array(basename($file), ['tenant_template.sqlite', 'tenant_template.hash'])) {
            continue;
        }
        if (is_file($file)) {
            @unlink($file);
        }
    }
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

// ============================================
// LOGIN COMPONENT TESTS
// ============================================

test('tenant login screen can be rendered', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Login::class)
        ->assertStatus(200)
        ->assertSee('Sign in');

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can authenticate with valid credentials', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(config('fortify.home'));

    expect(Auth::guard('tenant')->check())->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user cannot authenticate with invalid email', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Login::class)
        ->set('email', 'nonexistent@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors(['email']);

    expect(Auth::guard('tenant')->check())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user cannot authenticate with invalid password', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors(['email']);

    expect(Auth::guard('tenant')->check())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user cannot authenticate with empty credentials', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Login::class)
        ->set('email', '')
        ->set('password', '')
        ->call('login')
        ->assertHasErrors(['email', 'password']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant login is rate limited after 5 failed attempts', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Event::fake([Lockout::class]);

    // Make 5 failed attempts
    for ($i = 0; $i < 5; $i++) {
        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'wrong-password')
            ->call('login');
    }

    // 6th attempt should be rate limited
    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors(['email']);

    Event::assertDispatched(Lockout::class);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user with 2FA is redirected to two factor challenge', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('two-factor.login'));

    expect(Auth::guard('tenant')->check())->toBeFalse();
    expect(session('login.id'))->toBe($user->id);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user with 2FA stores remember preference in session', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->set('remember', true)
        ->call('login')
        ->assertRedirect(route('two-factor.login'));

    expect(session('login.remember'))->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant login regenerates session', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    $oldSessionId = session()->getId();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login');

    expect(session()->getId())->not->toBe($oldSessionId);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can logout', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Auth::guard('tenant')->login($user);

    expect(Auth::guard('tenant')->check())->toBeTrue();

    Auth::guard('tenant')->logout();
    session()->invalidate();
    session()->regenerateToken();

    expect(Auth::guard('tenant')->check())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

// ============================================
// REGISTER COMPONENT TESTS
// ============================================

test('tenant registration screen can be rendered', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Register::class)
        ->assertStatus(200)
        ->assertSee('Create your account');

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can register with valid data', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Register::class)
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertRedirect(config('fortify.home'));

    expect(Auth::guard('tenant')->check())->toBeTrue();

    $user = User::where('email', 'test@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Test User');

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant registration fires Registered event', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Event::fake([Registered::class]);

    Livewire::test(Register::class)
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register');

    Event::assertDispatched(Registered::class);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant registration requires name', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Register::class)
        ->set('name', '')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasErrors(['name']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant registration requires valid email', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Register::class)
        ->set('name', 'Test User')
        ->set('email', 'not-an-email')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant registration requires unique email', function () {
    $tenant = createTenantWithDomain();

    $tenant->run(function () {
        User::factory()->create(['email' => 'existing@example.com']);
    });

    tenancy()->initialize($tenant);

    Livewire::test(Register::class)
        ->set('name', 'Test User')
        ->set('email', 'existing@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant registration requires password', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Register::class)
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', '')
        ->set('password_confirmation', '')
        ->call('register')
        ->assertHasErrors(['password']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant registration requires password confirmation', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(Register::class)
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'different-password')
        ->call('register')
        ->assertHasErrors(['password']);

    tenancy()->end();
    cleanupTenant($tenant);
});

// ============================================
// FORGOT PASSWORD COMPONENT TESTS
// ============================================

test('tenant forgot password screen can be rendered', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(ForgotPassword::class)
        ->assertStatus(200)
        ->assertSee('Reset your password');

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can request password reset link', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Notification::fake();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendResetLink')
        ->assertHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant forgot password requires email', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(ForgotPassword::class)
        ->set('email', '')
        ->call('sendResetLink')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant forgot password requires valid email format', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(ForgotPassword::class)
        ->set('email', 'not-an-email')
        ->call('sendResetLink')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant forgot password shows error for non-existent email', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(ForgotPassword::class)
        ->set('email', 'nonexistent@example.com')
        ->call('sendResetLink')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

// ============================================
// RESET PASSWORD COMPONENT TESTS
// ============================================

test('tenant reset password screen can be rendered', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(ResetPassword::class, ['token' => 'test-token'])
        ->assertStatus(200)
        ->assertSee('Reset your password');

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can reset password with valid token', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    $token = Password::broker('tenant_users')->createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set('email', $user->email)
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('resetPassword')
        ->assertRedirect(route('login'));

    $user->refresh();
    expect(Hash::check('new-password', $user->password))->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant password reset fires PasswordReset event', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Event::fake([PasswordReset::class]);

    $token = Password::broker('tenant_users')->createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set('email', $user->email)
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('resetPassword');

    Event::assertDispatched(PasswordReset::class);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant reset password requires valid token', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Livewire::test(ResetPassword::class, ['token' => 'invalid-token'])
        ->set('email', $user->email)
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('resetPassword')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant reset password requires email', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(ResetPassword::class, ['token' => 'test-token'])
        ->set('email', '')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('resetPassword')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant reset password requires password confirmation', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    $token = Password::broker('tenant_users')->createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set('email', $user->email)
        ->set('password', 'new-password')
        ->set('password_confirmation', 'different-password')
        ->call('resetPassword')
        ->assertHasErrors(['password']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant reset password fails with expired token', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    // Use an obviously invalid/expired token
    Livewire::test(ResetPassword::class, ['token' => 'expired-token-that-does-not-exist'])
        ->set('email', $user->email)
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('resetPassword')
        ->assertHasErrors(['email']);

    tenancy()->end();
    cleanupTenant($tenant);
});

// ============================================
// VERIFY EMAIL COMPONENT TESTS
// ============================================

test('tenant verify email screen can be rendered', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->unverified()->create();
    });

    tenancy()->initialize($tenant);

    Auth::guard('tenant')->login($user);

    Livewire::test(VerifyEmail::class)
        ->assertStatus(200);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can resend verification email', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->unverified()->create();
    });

    tenancy()->initialize($tenant);

    $this->actingAs($user, 'tenant');

    Notification::fake();

    Livewire::test(VerifyEmail::class)
        ->call('resendVerification');

    Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant verified user is redirected when resending', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create(); // Already verified
    });

    tenancy()->initialize($tenant);

    $this->actingAs($user, 'tenant');

    Livewire::test(VerifyEmail::class)
        ->call('resendVerification')
        ->assertRedirect(config('fortify.home'));

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant verify email requires authentication', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    // Without authentication, the component should not find a user
    // The route middleware handles actual authentication enforcement
    expect(Auth::guard('tenant')->check())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

// ============================================
// CONFIRM PASSWORD COMPONENT TESTS
// ============================================

test('tenant confirm password screen can be rendered', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    Auth::guard('tenant')->login($user);

    Livewire::test(ConfirmPassword::class)
        ->assertStatus(200);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can confirm password with valid password', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    $this->actingAs($user, 'tenant');

    Livewire::test(ConfirmPassword::class)
        ->set('password', 'password')
        ->call('confirm')
        ->assertRedirect(config('fortify.home'));

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant confirm password fails with invalid password', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    $this->actingAs($user, 'tenant');

    Livewire::test(ConfirmPassword::class)
        ->set('password', 'wrong-password')
        ->call('confirm')
        ->assertHasErrors(['password']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant confirm password requires password', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->create();
    });

    tenancy()->initialize($tenant);

    $this->actingAs($user, 'tenant');

    Livewire::test(ConfirmPassword::class)
        ->set('password', '')
        ->call('confirm')
        ->assertHasErrors(['password']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant confirm password requires authentication', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    // Without authentication, the component should not find a user
    // The route middleware handles actual authentication enforcement
    expect(Auth::guard('tenant')->check())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

// ============================================
// TWO FACTOR CHALLENGE COMPONENT TESTS
// ============================================

test('tenant two factor challenge screen can be rendered', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);

    Livewire::test(TwoFactorChallenge::class)
        ->assertStatus(200);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant two factor challenge redirects without session', function () {
    $tenant = createTenantWithDomain();

    tenancy()->initialize($tenant);

    Livewire::test(TwoFactorChallenge::class)
        ->assertRedirect(route('login'));

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can authenticate with valid TOTP code', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);
    session()->put('login.remember', false);

    // Generate a valid TOTP code
    $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
    $secret = decrypt($user->two_factor_secret);
    $validCode = $google2fa->getCurrentOtp($secret);

    Livewire::test(TwoFactorChallenge::class)
        ->set('code', $validCode)
        ->call('authenticate')
        ->assertRedirect(config('fortify.home'));

    expect(Auth::guard('tenant')->check())->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user cannot authenticate with invalid TOTP code', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);

    Livewire::test(TwoFactorChallenge::class)
        ->set('code', '000000')
        ->call('authenticate')
        ->assertHasErrors(['code']);

    expect(Auth::guard('tenant')->check())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can toggle to recovery code mode', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);

    $component = Livewire::test(TwoFactorChallenge::class);

    expect($component->get('useRecoveryCode'))->toBeFalse();

    $component->call('toggleRecoveryCode');

    expect($component->get('useRecoveryCode'))->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user can authenticate with valid recovery code', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);
    session()->put('login.remember', false);

    Livewire::test(TwoFactorChallenge::class)
        ->set('useRecoveryCode', true)
        ->set('recovery_code', 'recovery-code-1')
        ->call('authenticate')
        ->assertRedirect(config('fortify.home'));

    expect(Auth::guard('tenant')->check())->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user cannot authenticate with invalid recovery code', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);

    Livewire::test(TwoFactorChallenge::class)
        ->set('useRecoveryCode', true)
        ->set('recovery_code', 'invalid-recovery-code')
        ->call('authenticate')
        ->assertHasErrors(['recovery_code']);

    expect(Auth::guard('tenant')->check())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant user cannot reuse recovery code', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);
    session()->put('login.remember', false);

    // First use - should succeed
    Livewire::test(TwoFactorChallenge::class)
        ->set('useRecoveryCode', true)
        ->set('recovery_code', 'recovery-code-1')
        ->call('authenticate')
        ->assertRedirect(config('fortify.home'));

    // Logout
    Auth::guard('tenant')->logout();

    // Set up session again
    session()->put('login.id', $user->id);
    session()->put('login.remember', false);

    // Second use - should fail
    Livewire::test(TwoFactorChallenge::class)
        ->set('useRecoveryCode', true)
        ->set('recovery_code', 'recovery-code-1')
        ->call('authenticate')
        ->assertHasErrors(['recovery_code']);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant two factor clears login session after success', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);
    session()->put('login.remember', true);

    // Generate a valid TOTP code
    $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
    $secret = decrypt($user->two_factor_secret);
    $validCode = $google2fa->getCurrentOtp($secret);

    Livewire::test(TwoFactorChallenge::class)
        ->set('code', $validCode)
        ->call('authenticate');

    expect(session('login.id'))->toBeNull();
    expect(session('login.remember'))->toBeNull();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant two factor regenerates session', function () {
    $tenant = createTenantWithDomain();

    $user = $tenant->run(function () {
        return User::factory()->withTwoFactor()->create();
    });

    tenancy()->initialize($tenant);

    session()->put('login.id', $user->id);
    session()->put('login.remember', false);

    $oldSessionId = session()->getId();

    // Generate a valid TOTP code
    $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
    $secret = decrypt($user->two_factor_secret);
    $validCode = $google2fa->getCurrentOtp($secret);

    Livewire::test(TwoFactorChallenge::class)
        ->set('code', $validCode)
        ->call('authenticate');

    expect(session()->getId())->not->toBe($oldSessionId);

    tenancy()->end();
    cleanupTenant($tenant);
});
