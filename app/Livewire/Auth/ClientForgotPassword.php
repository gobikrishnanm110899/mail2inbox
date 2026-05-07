<?php

namespace App\Livewire\Auth;

use App\Jobs\SendClientPasswordResetOtp;
use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Forgot Password | Eamil')]
class ClientForgotPassword extends Component
{
    public string $email = '';

    public function sendOtp(): void
    {
        $validated = $this->validate([
            'email' => ['required', 'email', 'exists:clients,email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $client = Client::query()->where('email', $email)->firstOrFail();
        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        session()->put('client_password_reset_email', $email);
        session()->forget('client_password_reset_verified');

        SendClientPasswordResetOtp::dispatchSync($email, (string) $client->name, $otp);

        session()->flash('success', 'A 6 digit OTP was sent to your email.');
        $this->redirectRoute('client.password.verify', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.client-forgot-password');
    }
}
