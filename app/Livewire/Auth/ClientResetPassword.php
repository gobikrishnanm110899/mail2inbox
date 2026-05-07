<?php

namespace App\Livewire\Auth;

use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Reset Password | Eamil')]
class ClientResetPassword extends Component
{
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        if (! session('client_password_reset_email')) {
            $this->redirectRoute('client.password.request', navigate: true);

            return;
        }

        if (! session('client_password_reset_verified')) {
            $this->redirectRoute('client.password.verify', navigate: true);
        }
    }

    public function resetPassword(): void
    {
        $validated = $this->validate([
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $email = (string) session('client_password_reset_email');

        Client::query()
            ->where('email', $email)
            ->firstOrFail()
            ->update(['password' => $validated['password']]);

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        session()->forget(['client_password_reset_email', 'client_password_reset_verified']);
        session()->flash('success', 'Password changed successfully. Login with your new password.');

        $this->redirectRoute('client.login', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.client-reset-password');
    }
}
