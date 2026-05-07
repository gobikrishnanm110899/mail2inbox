<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Models\UnsubscribeLog;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Unsubscribed Emails | Eamil')]
class UnsubscribedEmails extends Component
{
    use HasPagination;
    use HasClientProfile;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $brandId = $this->clientProfile()->id;
        $search = trim($this->search);

        $logs = UnsubscribeLog::query()
            ->where('company_id', $brandId)
            ->with(['template:id,title', 'company:id,name'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested
                        ->where('email', 'like', '%'.$search.'%')
                        ->orWhereHas('template', fn (Builder $templateQuery) => $templateQuery->where('title', 'like', '%'.$search.'%'));
                });
            })
            ->latest('unsubscribed_at')
            ->latest()
            ->paginate(12);

        return view('livewire.client.unsubscribed-emails', [
            'logs' => $logs,
            'total' => UnsubscribeLog::query()->where('company_id', $brandId)->count(),
            'normalizedSearch' => $search,
        ]);
    }

}
