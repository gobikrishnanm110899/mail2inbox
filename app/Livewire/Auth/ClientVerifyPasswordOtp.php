<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Verify OTP | Eamil')]
class ClientVerifyPasswordOtp extends Component
{
    public string $otp = '';

    public function mount(): void
    {
        if (! session('client_password_reset_email')) {
            $this->redirectRoute('client.password.request', navigate: true);
        }
    }

    public function verifyOtp(): void
    {
        $validated = $this->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $email = (string) session('client_password_reset_email');
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! $record->created_at || now()->diffInMinutes($record->created_at) > 10) {
            $this->addError('otp', 'This OTP is expired. Request a new code.');

            return;
        }

        if (! Hash::check($validated['otp'], $record->token)) {
            $this->addError('otp', 'The OTP is incorrect.');

            return;
        }

        session()->put('client_password_reset_verified', true);
        $this->redirectRoute('client.password.reset', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.client-verify-password-otp', [
            'email' => session('client_password_reset_email'),
        ]);
    }
}
