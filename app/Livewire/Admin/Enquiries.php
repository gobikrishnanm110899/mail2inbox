<?php

namespace App\Livewire\Admin;

use App\Models\Enquiry;
use App\Traits\HasPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Enquiries | Eamil')]
class Enquiries extends Component
{
    use HasPagination;

    public string $search = '';

    public function markContacted(int $enquiryId): void
    {
        Enquiry::query()->findOrFail($enquiryId)->update(['status' => 'contacted']);

        session()->flash('success', 'Enquiry marked as contacted.');
    }

    public function render()
    {
        $enquiries = Enquiry::query()
            ->when($this->search !== '', function ($query): void {
                $like = '%'.$this->search.'%';

                $query->where(function ($nested) use ($like): void {
                    $nested->where('organisation_name', 'like', $like)
                        ->orWhere('contact_name', 'like', $like)
                        ->orWhere('contact_email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('message', 'like', $like);
                });
            })
            ->latest()
            ->paginate(15);

        return view('livewire.admin.enquiries', [
            'enquiries' => $enquiries,
            'newCount' => Enquiry::query()->where('status', 'new')->count(),
        ]);
    }
}
