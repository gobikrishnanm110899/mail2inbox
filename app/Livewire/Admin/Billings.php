<?php

namespace App\Livewire\Admin;

use App\Models\Client;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Billings | Eamil')]
class Billings extends Component
{
    use HasPagination;

    public ?int $clientId = null;
    public string $search = '';
    public string $statusFilter = '';

    public function mount(?int $clientId = null): void
    {
        $this->clientId = $clientId;
    }

    public function updatingSearch(): void
    {
        $this->resetPage('adminBillingsPage');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage('adminBillingsPage');
    }

    public function render()
    {
        $selectedClient = $this->clientId
            ? Client::query()->findOrFail($this->clientId)
            : null;

        $campaigns = $this->campaignQuery()
            ->with(['client.account:id,name,organization,email,credits', 'template:id,title', 'emailList:id,name'])
            ->withCount([
                'recipients as sent_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_SENT),
                'recipients as bounced_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED),
            ])
            ->latest()
            ->paginate(10, ['*'], 'adminBillingsPage');

        $campaigns->getCollection()->transform(function (EmailCampaign $campaign): EmailCampaign {
            $accountCredits = (int) ($campaign->client?->account?->credits ?? 0);
            $usedCredits = (int) ($campaign->credits_deducted_count ?? 0);

            $campaign->setAttribute('credit_balance_before_display', $campaign->credit_balance_before ?? ($accountCredits + $usedCredits));
            $campaign->setAttribute('credit_balance_after_display', $campaign->credit_balance_after ?? $accountCredits);

            return $campaign;
        });

        $summary = $this->campaignQuery()
            ->selectRaw('COUNT(*) as campaigns_count')
            ->selectRaw('COALESCE(SUM(credits_deducted_count), 0) as used_credits_total')
            ->selectRaw('COALESCE(SUM(sent), 0) as sent_total')
            ->selectRaw('COALESCE(SUM(failed_count), 0) as failed_total')
            ->first();

        return view('livewire.admin.billings', [
            'selectedClient' => $selectedClient,
            'campaigns' => $campaigns,
            'summary' => [
                'current_credits' => $selectedClient
                    ? (int) $selectedClient->credits
                    : (int) Client::query()->sum('credits'),
                'used_credits' => (int) ($summary?->used_credits_total ?? 0),
                'sent' => (int) ($summary?->sent_total ?? 0),
                'failed' => (int) ($summary?->failed_total ?? 0),
                'campaigns' => (int) ($summary?->campaigns_count ?? 0),
            ],
            'statusOptions' => [
                '' => 'All campaigns',
                EmailCampaign::STATUS_QUEUED => 'Queued',
                EmailCampaign::STATUS_PROCESSING => 'Processing',
                EmailCampaign::STATUS_PAUSED => 'Paused',
                EmailCampaign::STATUS_COMPLETED => 'Completed',
                EmailCampaign::STATUS_COMPLETED_WITH_ERRORS => 'Completed with errors',
                EmailCampaign::STATUS_FAILED => 'Failed',
            ],
        ]);
    }

    public function campaignLabel(?EmailCampaign $campaign): string
    {
        if (! $campaign) {
            return 'Campaign removed';
        }

        $name = trim((string) $campaign->name);

        return $name !== '' ? $name : 'Run #'.$campaign->id;
    }

    public function statusClasses(string $status): string
    {
        return match ($status) {
            EmailCampaign::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
            EmailCampaign::STATUS_COMPLETED_WITH_ERRORS => 'bg-amber-100 text-amber-700',
            EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING => 'bg-blue-100 text-blue-700',
            EmailCampaign::STATUS_PAUSED => 'bg-sky-100 text-sky-700',
            EmailCampaign::STATUS_DRAFT => 'bg-slate-100 text-slate-700',
            default => 'bg-rose-100 text-rose-700',
        };
    }

    protected function campaignQuery(): Builder
    {
        return EmailCampaign::query()
            ->whereNotNull('last_started_at')
            ->where('status', '!=', EmailCampaign::STATUS_DRAFT)
            ->when($this->clientId !== null, function (Builder $query): void {
                $query->whereHas('client.account', fn (Builder $accountQuery) => $accountQuery->whereKey($this->clientId));
            })
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $nestedQuery): void {
                    $nestedQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('from_address', 'like', '%'.$this->search.'%')
                        ->orWhereHas('client.account', function (Builder $accountQuery): void {
                            $accountQuery
                                ->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('organization', 'like', '%'.$this->search.'%')
                                ->orWhere('email', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereHas('template', fn (Builder $templateQuery) => $templateQuery->where('title', 'like', '%'.$this->search.'%'));
                });
            });
    }
}
