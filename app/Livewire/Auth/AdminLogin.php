<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Admin Login | Eamil')]
class AdminLogin extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function updated(string $property): void
    {
        $this->validateOnly($property, $this->rules());
    }

    public function login(): void
    {
        $credentials = $this->validate($this->rules());

        if (! Auth::guard('admin')->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $this->remember)) {
            $this->addError('email', 'The provided admin credentials are invalid.');

            return;
        }

        request()->session()->regenerate();

        $this->redirectRoute('admin.dashboard', navigate: true);
    }

    protected function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    public function render()
    {
        return view('livewire.auth.admin-login');
    }
}
