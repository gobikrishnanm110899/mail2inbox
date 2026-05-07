<?php

namespace App\Livewire\Admin;

use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Services\CampaignService;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Campaigns | Eamil')]
class Campaigns extends Component
{
    use HasPagination;

    public string $search = '';
    public string $statusFilter = '';
    public $selectedCampaignId = null;
    public string $recipientView = '';
    public string $recipientSearch = '';

    public function mount(): void
    {
        $this->selectedCampaignId = EmailCampaign::query()
            ->whereIn('status', $this->visibleCampaignStatuses())
            ->latest()
            ->value('id');
    }

    public function updatingSearch(): void
    {
        $this->resetPage('campaignsPage');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage('campaignsPage');
    }

    public function updatingRecipientSearch(): void
    {
        $this->resetPage('recipientsPage');
    }

    public function selectCampaign(int $campaignId): void
    {
        $this->selectedCampaignId = $campaignId;
        $this->recipientView = '';
        $this->recipientSearch = '';
        $this->resetPage('recipientsPage');
    }

    public function setRecipientView(string $view = ''): void
    {
        $allowed = ['', 'all', 'sent', 'bounced'];

        if (! in_array($view, $allowed, true)) {
            return;
        }

        $this->recipientView = $view;
        $this->resetPage('recipientsPage');
    }

    public function rerunCampaign(int $campaignId): void
    {
        $campaign = EmailCampaign::query()->findOrFail($campaignId);
        app(CampaignService::class)->restartCampaign($campaign);

        $this->selectedCampaignId = $campaignId;
        $this->recipientView = '';
        $this->recipientSearch = '';
        $this->resetPage('recipientsPage');

        session()->flash('success', 'Campaign restarted from the admin console.');
    }

    public function pauseCampaign(int $campaignId): void
    {
        $campaign = EmailCampaign::query()->findOrFail($campaignId);
        app(CampaignService::class)->pauseCampaign($campaign);

        $this->selectedCampaignId = $campaignId;

        session()->flash('success', 'Campaign paused.');
    }

    public function resumeCampaign(int $campaignId): void
    {
        $campaign = EmailCampaign::query()->findOrFail($campaignId);
        app(CampaignService::class)->resumeCampaign($campaign);

        $this->selectedCampaignId = $campaignId;

        session()->flash('success', 'Campaign resumed and queued.');
    }

    public function render()
    {
        $campaigns = EmailCampaign::query()
            ->with(['client', 'template', 'emailList'])
            ->whereIn('status', $this->visibleCampaignStatuses())
            ->withCount([
                'recipients as sent_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_SENT),
                'recipients as bounced_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_BOUNCED),
            ])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($nestedQuery) {
                    $nestedQuery
                        ->whereHas('client', function ($clientQuery) {
                            $clientQuery
                                ->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('email', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereHas('template', fn ($templateQuery) => $templateQuery->where('title', 'like', '%'.$this->search.'%'))
                        ->orWhereHas('emailList', fn ($listQuery) => $listQuery->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->paginate(8, ['*'], 'campaignsPage');

        $selectedCampaign = $this->resolveSelectedCampaign($campaigns->first()?->id);
        $selectedStats = null;
        $recipients = null;
        $recipientViewState = 'queued';
        $providerIssue = null;

        if ($selectedCampaign) {
            $selectedStats = $this->buildRecipientStats($selectedCampaign);
            $recipientViewState = $this->normalizeRecipientView($this->recipientView, $selectedCampaign, $selectedStats);
            $providerIssue = $this->providerIssueSummary($selectedCampaign);
            $recipients = $this->recipientsQuery($selectedCampaign, $recipientViewState, trim($this->recipientSearch))
                ->paginate(10, ['*'], 'recipientsPage');
        }

        return view('livewire.admin.campaigns', [
            'campaigns' => $campaigns,
            'selectedCampaign' => $selectedCampaign,
            'selectedStats' => $selectedStats,
            'recipients' => $recipients,
            'recipientViewState' => $recipientViewState,
            'providerIssue' => $providerIssue,
            'statuses' => [
                ...$this->visibleCampaignStatuses(),
            ],
            'stats' => [
                'active' => EmailCampaign::query()->whereIn('status', [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING, EmailCampaign::STATUS_PAUSED])->count(),
                'completed' => EmailCampaign::query()->whereIn('status', [EmailCampaign::STATUS_COMPLETED, EmailCampaign::STATUS_COMPLETED_WITH_ERRORS])->count(),
                'sent' => EmailLog::query()->where('status', EmailLog::STATUS_SENT)->count(),
                'bounced' => EmailLog::query()->where('status', EmailLog::STATUS_BOUNCED)->count(),
            ],
        ]);
    }

    protected function resolveSelectedCampaign(?int $fallbackId): ?EmailCampaign
    {
        $selectedCampaignId = $this->selectedCampaignId ?: $fallbackId;

        if (! $selectedCampaignId) {
            return null;
        }

        return EmailCampaign::query()
            ->with(['client', 'template', 'emailList'])
            ->whereIn('status', $this->visibleCampaignStatuses())
            ->find($selectedCampaignId);
    }

    protected function visibleCampaignStatuses(): array
    {
        return [
            EmailCampaign::STATUS_QUEUED,
            EmailCampaign::STATUS_PROCESSING,
            EmailCampaign::STATUS_PAUSED,
            EmailCampaign::STATUS_COMPLETED,
            EmailCampaign::STATUS_COMPLETED_WITH_ERRORS,
            EmailCampaign::STATUS_FAILED,
        ];
    }

    protected function buildRecipientStats(EmailCampaign $campaign): array
    {
        $sent = $campaign->recipients()->where('status', EmailLog::STATUS_SENT)->count();
        $pending = $campaign->recipients()->where('status', EmailLog::STATUS_PENDING)->count();
        $retry = $campaign->recipients()
            ->where('status', EmailLog::STATUS_PENDING)
            ->whereNotNull('response')
            ->where('response', '!=', '')
            ->count();
        $queued = max(0, $pending - $retry);
        $failed = $campaign->recipients()->where('status', EmailLog::STATUS_FAILED)->count();
        $bounced = $campaign->recipients()->where('status', EmailLog::STATUS_BOUNCED)->count();

        return [
            'total' => max((int) $campaign->total, $sent + $pending + $failed + $bounced),
            'sent' => $sent,
            'pending' => $pending,
            'queued' => $queued,
            'retry' => $retry,
            'failed' => $failed,
            'bounced' => $bounced,
        ];
    }

    protected function normalizeRecipientView(string $view, EmailCampaign $campaign, array $stats): string
    {
        $allowed = ['all', 'sent', 'bounced'];

        if (in_array($view, $allowed, true)) {
            return $view;
        }

        if (in_array($campaign->status, [EmailCampaign::STATUS_COMPLETED, EmailCampaign::STATUS_COMPLETED_WITH_ERRORS], true)) {
            return 'sent';
        }

        return 'bounced';
    }

    protected function recipientsQuery(EmailCampaign $campaign, string $view, string $search): Builder|HasMany
    {
        $query = $campaign->recipients();

        $this->applyRecipientView($query, $view);

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->where('contact_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('response', 'like', '%'.$search.'%');
            });
        }

        return $query
            ->orderByRaw("CASE status WHEN 'sent' THEN 1 WHEN 'pending' THEN 2 WHEN 'failed' THEN 3 ELSE 4 END")
            ->orderByDesc('queued_at')
            ->orderByDesc('sent_at')
            ->orderByDesc('last_attempt_at')
            ->orderBy('id');
    }

    protected function applyRecipientView(Builder|HasMany $query, string $view): void
    {
        match ($view) {
            'queued' => $query->where('status', EmailLog::STATUS_PENDING)
                ->where(function (Builder $builder): void {
                    $builder->whereNull('response')
                        ->orWhere('response', '');
                }),
            'retry' => $query->where('status', EmailLog::STATUS_PENDING)
                ->whereNotNull('response')
                ->where('response', '!=', ''),
            'sent' => $query->where('status', EmailLog::STATUS_SENT),
            'bounced' => $query->where('status', EmailLog::STATUS_BOUNCED),
            default => null,
        };
    }

    protected function providerIssueSummary(EmailCampaign $campaign): ?array
    {
        $recipient = $campaign->recipients()
            ->where(function ($query) {
                $query
                    ->where(function ($pendingQuery) {
                        $pendingQuery->where('status', EmailLog::STATUS_PENDING)
                            ->whereNotNull('response')
                            ->where('response', '!=', '');
                    })
                    ->orWhere('status', EmailLog::STATUS_FAILED);
            })
            ->orderByDesc('last_attempt_at')
            ->first();

        if (! $recipient || ! $recipient->response) {
            return null;
        }

        $message = (string) $recipient->response;
        $lower = Str::lower($message);

        if (str_contains($lower, 'daily user sending limit exceeded') || str_contains($lower, 'sending limit exceeded')) {
            return [
                'title' => 'Sending limit reached',
                'detail' => 'The connected provider is temporarily rejecting more mail. The campaign can be resumed after the provider limit resets or the sender is changed.',
            ];
        }

        if (str_contains($lower, 'authentication failed') || str_contains($lower, 'invalid login') || str_contains($lower, 'username and password not accepted')) {
            return [
                'title' => 'Mail authentication failed',
                'detail' => 'The sender credentials were rejected. Ask the client to update SMTP Settings before resuming this campaign.',
            ];
        }

        return [
            'title' => 'Recent provider error',
            'detail' => Str::limit($message, 220),
        ];
    }
}
