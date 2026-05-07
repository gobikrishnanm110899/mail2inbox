<?php

namespace App\Livewire\Front;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Contact | Eamil')]
class Contact extends Component
{
    public string $name = '';

    public string $email = '';

    public string $company = '';

    public string $message = '';

    public function updated(string $property): void
    {
        $this->validateOnly($property, $this->rules());
    }

    public function submit(): void
    {
        $this->validate($this->rules());

        session()->flash('success', 'Thanks. Your message has been queued for the Eamil team.');

        $this->reset(['name', 'email', 'company', 'message']);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function render()
    {
        return view('livewire.front.contact');
    }
}
