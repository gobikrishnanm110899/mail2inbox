<?php

namespace App\Livewire\Auth;

use App\Models\Client;
use App\Models\Plan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Register | Eamil')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function updated(string $property): void
    {
        $this->validateOnly($property, $this->rules());
    }

    public function register(): void
    {
        $validated = $this->validate($this->rules());
        $starterPlan = Plan::query()->orderBy('price')->first();

        $client = Client::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'password' => $validated['password'],
            'credits' => $starterPlan?->email_limit ?? 1000,
            'plan_id' => $starterPlan?->id,
            'timezone' => config('app.timezone'),
            'status' => 'active',
        ]);

        Auth::guard('client')->login($client);
        session()->regenerate();

        $this->redirectRoute('client.dashboard', navigate: true);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('clients', 'email')],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', 'min:8'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'organisation name',
            'email' => 'contact email',
            'phone' => 'phone number',
        ];
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
