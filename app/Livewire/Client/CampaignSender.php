<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Livewire\Client\Concerns\InteractsWithSmtpConfiguration;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Services\CampaignRuntimeService;
use App\Services\CampaignService;
use App\Services\QueueWorkerService;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Campaign Run | Eamil')]
class CampaignSender extends Component
{
    use HasPagination;
    use HasClientProfile;
    use InteractsWithSmtpConfiguration;

    private const PREVIEW_LIMIT = 15;
    private const RECIPIENTS_PER_PAGE = 15;

    public int $selectedCampaignId;
    #[Url(as: 'section', history: true)]
    public string $detailSection = 'queue';
    #[Url(as: 'view', history: true)]
    public string $recipientView = '';
    public string $recipientSearch = '';
    public bool $hasSeenActiveSend = false;
    public bool $showCompletionModal = false;

    public function mount(int $campaign): void
    {
        $this->selectedCampaignId = $this->ownedCampaign($campaign)->id;
    }

    public function updatingRecipientSearch(): void
    {
        $this->resetPage('recipientsPage');
    }

    public function pauseCampaign(int $campaignId): void
    {
        $campaign = $this->ownedCampaign($campaignId);
        app(CampaignService::class)->pauseCampaign($campaign);
        session()->flash('success', 'Send run paused. Pending recipients were released from the active browser queue.');
    }

    public function startDraftCampaign(int $campaignId): void
    {
        $campaign = $this->ownedCampaign($campaignId);

        if (! $this->ensureSmtpConfigured($this->clientProfile(), $campaign->from_address)) {
            return;
        }

        if (blank($campaign->from_address)) {
            session()->flash('error', 'Select an approved from email before starting this campaign.');

            return;
        }

        if (! $this->ensureApprovedBrandSender($this->clientProfile(), $campaign->from_address)) {
            return;
        }

        $campaignService = app(CampaignService::class);

        if (! $this->ensureEnoughCredits($campaign, $campaignService)) {
            return;
        }

        $campaign = $campaignService->queueCampaign($campaign, dispatch: false);
        $runtime = app(CampaignRuntimeService::class)->activate($campaign);
        $this->hasSeenActiveSend = true;
        session()->flash('success', app(CampaignRuntimeService::class)->statusMessage($runtime, 'Send run started.'));
    }

    public function resumeCampaign(int $campaignId): void
    {
        $campaign = $this->ownedCampaign($campaignId);

        if (! $this->ensureSmtpConfigured($this->clientProfile(), $campaign->from_address)) {
            return;
        }

        if (blank($campaign->from_address)) {
            session()->flash('error', 'Select an approved from email before resuming this campaign.');

            return;
        }

        if (! $this->ensureApprovedBrandSender($this->clientProfile(), $campaign->from_address)) {
            return;
        }

        $campaignService = app(CampaignService::class);

        if (! $this->ensureEnoughCredits($campaign, $campaignService)) {
            return;
        }

        $campaign = $campaignService->resumeCampaign($campaign, dispatch: false);
        $runtime = app(CampaignRuntimeService::class)->activate($campaign);
        $this->hasSeenActiveSend = true;
        session()->flash('success', app(CampaignRuntimeService::class)->statusMessage($runtime, 'Send run resumed.'));
    }

    public function rerunCampaign(int $campaignId): void
    {
        $campaign = $this->ownedCampaign($campaignId);

        if (! $this->ensureSmtpConfigured($this->clientProfile(), $campaign->from_address)) {
            return;
        }

        if (blank($campaign->from_address)) {
            session()->flash('error', 'Select an approved from email before rerunning this campaign.');

            return;
        }

        if (! $this->ensureApprovedBrandSender($this->clientProfile(), $campaign->from_address)) {
            return;
        }

        $campaignService = app(CampaignService::class);

        if (! $this->ensureEnoughCredits($campaign, $campaignService)) {
            return;
        }

        $campaign = $campaignService->restartCampaign($campaign, dispatch: false);
        $runtime = app(CampaignRuntimeService::class)->activate($campaign);
        $this->recipientView = '';
        $this->recipientSearch = '';
        $this->hasSeenActiveSend = true;
        $this->resetPage('recipientsPage');
        session()->flash('success', app(CampaignRuntimeService::class)->statusMessage($runtime, 'Send run restarted.'));
    }

    public function processBrowserBatch(): void
    {
        $campaign = $this->ownedCampaign($this->selectedCampaignId);
        $queueWorker = app(QueueWorkerService::class);

        if ($this->usesAsyncQueue() && $queueWorker->isRunning()) {
            $this->markActiveSendSeen($campaign);
            app(CampaignService::class)->syncProgress($campaign);

            return;
        }

        if (! in_array($campaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING], true)) {
            app(CampaignService::class)->syncProgress($campaign);

            return;
        }

        $this->markActiveSendSeen($campaign);
        app(CampaignService::class)->processBrowserBatch($campaign);
    }

    public function setRecipientView(string $view = ''): void
    {
        $allowed = ['', 'all', 'current', 'retry', 'sent', 'bounced'];

        if (! in_array($view, $allowed, true)) {
            return;
        }

        $this->recipientView = $view;
        $this->resetPage('recipientsPage');
    }

    public function clearRecipientSearch(): void
    {
        $this->recipientSearch = '';
        $this->resetPage('recipientsPage');
    }

    public function setDetailSection(string $section): void
    {
        if (! in_array($section, ['queue', 'issues', 'recipients'], true)) {
            return;
        }

        $this->detailSection = $section;
    }

    public function render()
    {
        $campaign = EmailCampaign::query()
            ->where('client_id', $this->clientProfile()->id)
            ->with(['template:id,title,subject', 'emailList' => fn ($query) => $query->select(['id', 'name'])->withCount('contacts')])
            ->findOrFail($this->selectedCampaignId);
        $audienceLists = app(CampaignService::class)->audienceListsForCampaign($campaign);

        if ($campaign->status !== EmailCampaign::STATUS_DRAFT) {
            $campaign = app(CampaignService::class)->syncProgress($campaign);
        }
        $this->updateCompletionModalState($campaign);
        $selectedStats = $this->buildRecipientStats($campaign);
        $processedCount = $selectedStats['sent'] + $selectedStats['failed'] + $selectedStats['bounced'];
        $completionRate = $selectedStats['total'] > 0
            ? (int) round(($processedCount / $selectedStats['total']) * 100)
            : 0;
        $recipientViewState = $this->normalizeRecipientView($this->recipientView, $campaign, $selectedStats);
        $recentSent = collect();
        $currentQueuePreview = collect();
        $retryPreview = collect();
        $failedPreview = collect();
        $recipients = null;

        if ($this->detailSection === 'queue') {
            $recentSent = $campaign->recipients()
                ->select(['id', 'email', 'contact_name', 'status', 'sent_at'])
                ->where('status', EmailLog::STATUS_SENT)
                ->orderByDesc('sent_at')
                ->orderByDesc('id')
                ->limit(self::PREVIEW_LIMIT)
                ->get();
            $currentQueuePreview = $this->currentQueueQuery($campaign)
                ->select(['id', 'email', 'contact_name', 'status', 'response', 'queued_at'])
                ->limit(self::PREVIEW_LIMIT)
                ->get();
        }

        if ($this->detailSection === 'issues') {
            $retryPreview = $this->retryRecipientsQuery($campaign)
                ->select(['id', 'email', 'contact_name', 'status', 'response', 'last_attempt_at'])
                ->orderByDesc('last_attempt_at')
                ->limit(self::PREVIEW_LIMIT)
                ->get();
            $failedPreview = $campaign->recipients()
                ->select(['id', 'email', 'contact_name', 'status', 'response', 'last_attempt_at'])
                ->where('status', EmailLog::STATUS_BOUNCED)
                ->orderByDesc('last_attempt_at')
                ->orderByDesc('id')
                ->limit(self::PREVIEW_LIMIT)
                ->get();
        }

        if ($this->detailSection === 'recipients') {
            $recipients = $this->recipientsQuery($campaign, $recipientViewState, trim($this->recipientSearch))
                ->paginate(self::RECIPIENTS_PER_PAGE, ['*'], 'recipientsPage');
        }

        $providerIssue = $this->providerIssueSummary($campaign);
        $queueWorker = app(QueueWorkerService::class);
        $workerRunning = $this->usesAsyncQueue() && $queueWorker->isRunning();

        return view('livewire.client.campaign-sender', [
            'campaign' => $campaign,
            'audienceLists' => $audienceLists,
            'detailSection' => $this->detailSection,
            'selectedStats' => $selectedStats,
            'processedCount' => $processedCount,
            'completionRate' => $completionRate,
            'recentSent' => $recentSent,
            'currentQueuePreview' => $currentQueuePreview,
            'retryPreview' => $retryPreview,
            'failedPreview' => $failedPreview,
            'recipients' => $recipients,
            'recipientViewState' => $recipientViewState,
            'providerIssue' => $providerIssue,
            'showCompletionModal' => $this->showCompletionModal,
            'workerRunning' => $workerRunning,
            'workerCommand' => $queueWorker->manualCommand(),
            'browserBatchSize' => app(CampaignService::class)->browserBatchSize(),
            'smtpConfiguration' => $this->smtpConfigurationState($this->clientProfile(), $campaign->from_address),
        ]);
    }

    protected function markActiveSendSeen(EmailCampaign $campaign): void
    {
        if (in_array($campaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING], true)) {
            $this->hasSeenActiveSend = true;
        }
    }

    protected function updateCompletionModalState(EmailCampaign $campaign): void
    {
        if (in_array($campaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING], true)) {
            $this->hasSeenActiveSend = true;
            $this->showCompletionModal = false;

            return;
        }

        $this->showCompletionModal = $this->hasSeenActiveSend
            && in_array($campaign->status, [EmailCampaign::STATUS_COMPLETED, EmailCampaign::STATUS_COMPLETED_WITH_ERRORS], true);
    }

    protected function buildRecipientStats(EmailCampaign $campaign): array
    {
        $stats = $campaign->recipients()
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent_total', [EmailLog::STATUS_SENT])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_total', [EmailLog::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? AND response IS NOT NULL AND response != ? THEN 1 ELSE 0 END), 0) as retry_total', [EmailLog::STATUS_PENDING, ''])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed_total', [EmailLog::STATUS_FAILED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as bounced_total', [EmailLog::STATUS_BOUNCED])
            ->first();

        $sent = (int) ($stats?->sent_total ?? 0);
        $pending = (int) ($stats?->pending_total ?? 0);
        $retry = (int) ($stats?->retry_total ?? 0);
        $failed = (int) ($stats?->failed_total ?? 0);
        $bounced = (int) ($stats?->bounced_total ?? 0);
        $waiting = max(0, $pending - $retry);

        return [
            'total' => $sent + $pending + $failed + $bounced,
            'sent' => $sent,
            'pending' => $pending,
            'retry' => $retry,
            'waiting' => $waiting,
            'ready_now' => $waiting,
            'failed' => $failed,
            'bounced' => $bounced,
        ];
    }

    protected function usesAsyncQueue(): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        $connection = (string) config('queue.default');

        return (string) config("queue.connections.{$connection}.driver") !== 'sync';
    }

    protected function normalizeRecipientView(string $view, EmailCampaign $campaign, array $stats): string
    {
        if ($view === 'all' || $view === '') {
            return 'all';
        }

        if ($view === 'current' && $stats['waiting'] > 0) {
            return 'current';
        }

        if ($view === 'retry' && $stats['retry'] > 0) {
            return 'retry';
        }

        if ($view === 'sent' && $stats['sent'] > 0) {
            return 'sent';
        }

        if ($view === 'bounced' && $stats['bounced'] > 0) {
            return 'bounced';
        }

        return 'all';
    }

    protected function recipientsQuery(EmailCampaign $campaign, string $view, string $search): Builder|HasMany
    {
        $query = $campaign->recipients();

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->where('contact_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('response', 'like', '%'.$search.'%');
            });
        }

        $this->applyRecipientView($query, $view);

        return $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('sent_at')
            ->orderByDesc('last_attempt_at')
            ->orderBy('id');
    }

    protected function applyRecipientView(Builder|HasMany $query, string $view): void
    {
        match ($view) {
            'current' => $query->where('status', EmailLog::STATUS_PENDING)
                ->where(function (Builder $builder): void {
                    $builder->whereNull('response')
                        ->orWhere('response', '');
                }),
            'retry' => $query->where('status', EmailLog::STATUS_PENDING)
                ->whereNotNull('response')
                ->where('response', '!=', ''),
            'sent' => $query->where('status', EmailLog::STATUS_SENT),
            'failed' => $query->where('status', EmailLog::STATUS_FAILED),
            'bounced' => $query->where('status', EmailLog::STATUS_BOUNCED),
            default => null,
        };
    }

    protected function currentQueueQuery(EmailCampaign $campaign): Builder|HasMany
    {
        return $campaign->recipients()
            ->where('status', EmailLog::STATUS_PENDING)
            ->where(function (Builder $query): void {
                $query->whereNull('response')
                    ->orWhere('response', '');
            })
            ->orderBy('id');
    }

    protected function retryRecipientsQuery(EmailCampaign $campaign): Builder|HasMany
    {
        return $campaign->recipients()
            ->where('status', EmailLog::STATUS_PENDING)
            ->whereNotNull('response')
            ->where('response', '!=', '');
    }

    protected function providerIssueSummary(EmailCampaign $campaign): ?array
    {
        $recipient = $this->retryRecipientsQuery($campaign)
            ->orderByDesc('last_attempt_at')
            ->first();

        if (! $recipient) {
            $recipient = $campaign->recipients()
                ->where('status', EmailLog::STATUS_FAILED)
                ->orderByDesc('last_attempt_at')
                ->first();
        }

        if (! $recipient || ! $recipient->response) {
            return null;
        }

        $message = (string) $recipient->response;
        $lower = Str::lower($message);

        if (str_contains($lower, 'daily user sending limit exceeded') || str_contains($lower, 'sending limit exceeded')) {
            return [
                'title' => 'Gmail sending limit reached',
                'detail' => 'The current sender is rejecting new emails right now. Already sent recipients stay complete. Resume later after the limit resets, or change the sender in SMTP Settings.',
            ];
        }

        if (str_contains($lower, 'authentication failed') || str_contains($lower, 'invalid login') || str_contains($lower, 'username and password not accepted')) {
            return [
                'title' => 'Mail login failed',
                'detail' => 'The configured mail account was rejected by the provider. Update SMTP Settings before resuming this campaign.',
            ];
        }

        return [
            'title' => 'Recent mail error',
            'detail' => Str::limit($message, 220),
        ];
    }

    protected function ensureEnoughCredits(EmailCampaign $campaign, CampaignService $campaignService): bool
    {
        $client = $this->clientProfile();
        $availableCredits = (int) ($client->account?->credits ?? 0);
        $neededCredits = $campaign->status === EmailCampaign::STATUS_PAUSED
            ? max(0, $campaignService->audienceContactsCount($campaign) - (int) $campaign->sent - (int) $campaign->failed_count)
            : $campaignService->audienceContactsCount($campaign);

        if ($neededCredits <= $availableCredits) {
            return true;
        }

        session()->flash('error', 'This send needs '.number_format($neededCredits).' credits, but only '.number_format($availableCredits).' credits are available. Buy credits before starting.');

        return false;
    }

    protected function ownedCampaign(int $campaignId): EmailCampaign
    {
        return EmailCampaign::query()
            ->where('client_id', $this->clientProfile()->id)
            ->findOrFail($campaignId);
    }
}
