<?php

namespace App\Livewire\Client;

use App\Models\Client;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Settings | Eamil')]
class Settings extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $currentPassword = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $client = $this->clientAccount();

        $this->name = (string) $client->name;
        $this->email = (string) $client->email;
        $this->phone = (string) ($client->phone ?? '');
    }

    public function updateProfile(): void
    {
        $client = $this->clientAccount();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190', Rule::unique('clients', 'email')->ignore($client->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $client->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim((string) $validated['phone']) ?: null,
        ]);

        session()->put('client_account_name', $client->name);
        session()->put('client_account_email', $client->email);
        session()->put('client_account_phone', $client->phone);
        session()->flash('success', 'Account details updated.');
    }

    public function updatePassword(): void
    {
        $client = $this->clientAccount();

        $validated = $this->validate([
            'currentPassword' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        if (! Hash::check($validated['currentPassword'], $client->password)) {
            $this->addError('currentPassword', 'The current password is incorrect.');

            return;
        }

        $client->update([
            'password' => $validated['password'],
        ]);

        $this->reset('currentPassword', 'password', 'password_confirmation');
        session()->flash('success', 'Password updated.');
    }

    public function render()
    {
        return view('livewire.client.settings', [
            'client' => $this->clientAccount(),
        ]);
    }

    protected function clientAccount(): Client
    {
        return Client::query()->findOrFail(auth('client')->id());
    }
}
