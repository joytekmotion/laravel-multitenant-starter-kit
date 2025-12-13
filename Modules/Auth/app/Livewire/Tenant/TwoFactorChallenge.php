<?php

namespace Modules\Auth\Livewire\Tenant;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Tenant\Models\TenantUser as User;

#[Layout('components.layouts.auth')]
class TwoFactorChallenge extends Component
{
    public string $code = '';

    public string $recovery_code = '';

    public bool $useRecoveryCode = false;

    public function mount(): void
    {
        if (! session('login.id')) {
            $this->redirect(route('login'), navigate: true);
        }
    }

    public function toggleRecoveryCode(): void
    {
        $this->useRecoveryCode = ! $this->useRecoveryCode;
        $this->reset(['code', 'recovery_code']);
    }

    public function authenticate(): void
    {
        $user = User::find(session('login.id'));

        if (! $user) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        if ($this->useRecoveryCode) {
            $this->authenticateWithRecoveryCode($user);
        } else {
            $this->authenticateWithCode($user);
        }
    }

    protected function authenticateWithCode(User $user): void
    {
        $this->validate([
            'code' => ['required', 'string'],
        ]);

        if (! $user->two_factor_secret || ! $this->validTwoFactorCode($user, $this->code)) {
            throw ValidationException::withMessages([
                'code' => __('The provided two factor authentication code was invalid.'),
            ]);
        }

        $this->completeLogin($user);
    }

    protected function authenticateWithRecoveryCode(User $user): void
    {
        $this->validate([
            'recovery_code' => ['required', 'string'],
        ]);

        $recoveryCode = collect($user->recoveryCodes())->first(function ($code) {
            return hash_equals($code, $this->recovery_code);
        });

        if (! $recoveryCode) {
            throw ValidationException::withMessages([
                'recovery_code' => __('The provided recovery code was invalid.'),
            ]);
        }

        $user->replaceRecoveryCode($recoveryCode);

        $this->completeLogin($user);
    }

    protected function validTwoFactorCode(User $user, string $code): bool
    {
        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);

        return $google2fa->verifyKey(
            decrypt($user->two_factor_secret),
            $code
        );
    }

    protected function completeLogin(User $user): void
    {
        Auth::guard('tenant')->login($user, session('login.remember', false));

        session()->forget(['login.id', 'login.remember']);
        session()->regenerate();

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }

    public function render()
    {
        return view('auth::tenant.two-factor-challenge');
    }
}
