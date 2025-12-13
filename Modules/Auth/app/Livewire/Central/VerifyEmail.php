<?php

namespace Modules\Auth\Livewire\Central;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class VerifyEmail extends Component
{
    public function resendVerification(): void
    {
        $user = Auth::guard('web')->user();

        if ($user->hasVerifiedEmail()) {
            $this->redirect(route('dashboard', absolute: false), navigate: true);

            return;
        }

        $user->sendEmailVerificationNotification();

        session()->flash('status', 'verification-link-sent');
    }

    public function render()
    {
        return view('auth::central.verify-email');
    }
}
