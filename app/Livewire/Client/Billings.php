<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Billings | Eamil')]
class Billings extends Component
{
    use HasPagination;
    use HasClientProfile;

    public string $statusFilter = '';

    public function updatingStatusFilter(): void
    {
        $this->resetPage('billingsPage');
    }

    public function render()
    {
        $account = auth('client')->user();
        $brandIds = $account->companyProfiles()->pluck('id');

        $campaigns = EmailCampaign::query()
            ->whereIn('client_id', $brandIds)
            ->whereNotNull('last_started_at')
            ->where('status', '!=', EmailCampaign::STATUS_DRAFT)
            ->with(['client:id,name,client_id', 'template:id,title', 'emailList:id,name'])
            ->withCount([
                'recipients as sent_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_SENT),
                'recipients as pending_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_PENDING),
                'recipients as failed_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_FAILED),
            ])
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->paginate(10, ['*'], 'billingsPage');

        $creditLedger = $this->creditLedgerMap($brandIds, (int) ($account?->credits ?? 0));
        $campaigns->getCollection()->transform(function (EmailCampaign $campaign) use ($creditLedger): EmailCampaign {
            $ledger = $creditLedger[$campaign->id] ?? [
                'before' => null,
                'after' => null,
            ];

            $campaign->setAttribute('credit_balance_before_display', $ledger['before']);
            $campaign->setAttribute('credit_balance_after_display', $ledger['after']);

            return $campaign;
        });

        $summary = EmailCampaign::query()
            ->whereIn('client_id', $brandIds)
            ->whereNotNull('last_started_at')
            ->where('status', '!=', EmailCampaign::STATUS_DRAFT)
            ->selectRaw('COUNT(*) as campaigns_count')
            ->selectRaw('COALESCE(SUM(credits_deducted_count), 0) as used_credits_total')
            ->selectRaw('COALESCE(SUM(sent), 0) as sent_total')
            ->selectRaw('COALESCE(SUM(failed_count), 0) as failed_total')
            ->first();

        return view('livewire.client.billings', [
            'account' => $account,
            'brand' => null,
            'campaigns' => $campaigns,
            'summary' => [
                'current_credits' => (int) ($account?->credits ?? 0),
                'brand_credits' => (int) ($brand->credits ?? 0),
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

        return $name !== '' ? $name : 'Campaign #'.$campaign->id;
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

    protected function creditLedgerMap($brandIds, int $currentCredits): array
    {
        $rows = EmailCampaign::query()
            ->whereIn('client_id', $brandIds)
            ->whereNotNull('last_started_at')
            ->where('status', '!=', EmailCampaign::STATUS_DRAFT)
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->get(['id', 'credits_deducted_count', 'credit_balance_before', 'credit_balance_after']);

        $runningCredits = $currentCredits;
        $ledger = [];

        foreach ($rows as $row) {
            $usedCredits = (int) ($row->credits_deducted_count ?? 0);
            $beforeCredits = $row->credit_balance_before;
            $afterCredits = $row->credit_balance_after;

            if ($beforeCredits === null || $afterCredits === null) {
                $afterCredits = $runningCredits;
                $beforeCredits = $runningCredits + $usedCredits;
            }

            $ledger[$row->id] = [
                'before' => (int) $beforeCredits,
                'after' => (int) $afterCredits,
            ];

            $runningCredits = (int) $beforeCredits;
        }

        return $ledger;
    }

}
