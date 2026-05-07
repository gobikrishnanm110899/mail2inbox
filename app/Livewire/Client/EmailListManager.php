<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\InteractsWithEmailListWorkspace;
use App\Models\EmailList;
use App\Traits\HasPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Email Lists | Eamil')]
class EmailListManager extends Component
{
    use HasPagination;
    use InteractsWithEmailListWorkspace;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage('listsPage');
    }

    public function render()
    {
        $client = $this->clientProfile();
        $search = trim($this->search);

        $lists = EmailList::query()
            ->where('company_id', $client->id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->withCount('campaigns')
            ->withCount([
                'contacts as contacts_count' => function ($query) use ($client): void {
                    $query->where('contacts.company_id', $client->id);
                    $this->applyContactEmailValidityScope($query, true, 'contacts.email');
                },
            ])
            ->latest()
            ->paginate(10, ['*'], 'listsPage');

        return view('livewire.client.email-list-workspace', [
            'pageMode' => 'library',
            'lists' => $lists,
        ]);
    }
}
