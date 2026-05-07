<?php

namespace App\Livewire\Auth;

use App\Jobs\SendClientPasswordResetOtp;
use App\Models\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Client Login | Eamil')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public bool $canCreatePassword = false;

    public function updated(string $property): void
    {
        $this->validateOnly($property, $this->rules());

        if ($property === 'email') {
            $this->refreshPasswordSetupState();
        }
    }

    public function login(): void
    {
        $this->refreshPasswordSetupState();
        $credentials = $this->validate($this->rules());

        if ($this->canCreatePassword) {
            $this->addError('password', 'Create your password first using the button below.');

            return;
        }

        if (! Auth::guard('client')->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $this->remember)) {
            $this->addError('email', 'The provided client credentials do not match our records.');

            return;
        }

        request()->session()->regenerate();

        $this->redirectRoute('client.dashboard');
    }

    public function createPassword(): void
    {
        $validated = $this->validate([
            'email' => ['required', 'email', 'exists:clients,email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $client = Client::query()->where('email', $email)->firstOrFail();

        if (filled($client->password)) {
            $this->redirectRoute('client.password.request', navigate: true);

            return;
        }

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

    protected function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    protected function refreshPasswordSetupState(): void
    {
        $email = strtolower(trim($this->email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->canCreatePassword = false;

            return;
        }

        $this->canCreatePassword = Client::query()
            ->where('email', $email)
            ->where(function ($query): void {
                $query->whereNull('password')
                    ->orWhere('password', '');
            })
            ->exists();
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
