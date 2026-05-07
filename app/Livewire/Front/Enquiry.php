<?php

namespace App\Livewire\Front;

use App\Models\Enquiry as EnquiryModel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Enquiry | Eamil')]
class Enquiry extends Component
{
    public string $organisation_name = '';

    public string $contact_name = '';

    public string $contact_email = '';

    public string $phone = '';

    public string $message = '';

    public function updated(string $property): void
    {
        $this->validateOnly($property, $this->rules());
    }

    public function submit(): void
    {
        $validated = $this->validate($this->rules());

        EnquiryModel::query()->create($validated);

        session()->flash('success', 'Thanks. Your enquiry has been sent to the Eamil team.');

        $this->reset(['organisation_name', 'contact_name', 'contact_email', 'phone', 'message']);
    }

    protected function rules(): array
    {
        return [
            'organisation_name' => ['required', 'string', 'max:190'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'organisation_name' => 'organisation name',
            'contact_name' => 'contact name',
            'contact_email' => 'contact email',
        ];
    }

    public function render()
    {
        return view('livewire.front.enquiry');
    }
}
