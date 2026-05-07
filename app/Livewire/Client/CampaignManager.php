<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Livewire\Client\Concerns\InteractsWithSmtpConfiguration;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Services\CampaignRuntimeService;
use App\Services\CampaignService;
use App\Traits\HasPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Campaigns | Eamil')]
class CampaignManager extends Component
{
    use HasPagination;
    use HasClientProfile;
    use InteractsWithSmtpConfiguration;

    public function startDraftCampaign(int $campaignId)
    {
        $client = $this->clientProfile();
        $campaign = $this->ownedCampaign($campaignId);

        if (! $this->ensureSmtpConfigured($client, $campaign->from_address)) {
            return;
        }

        if (blank($campaign->from_address)) {
            session()->flash('error', 'Select an approved from email before starting this campaign.');

            return $this->redirectRoute('client.campaigns.edit', ['campaign' => $campaign->id], navigate: true);
        }

        if (! $this->ensureApprovedBrandSender($client, $campaign->from_address)) {
            return;
        }

        $campaignService = app(CampaignService::class);
        $audienceCount = $campaignService->audienceContactsCount($campaign);
        $availableCredits = (int) ($client->account?->credits ?? 0);

        if ($audienceCount > $availableCredits) {
            session()->flash('error', 'This send needs '.number_format($audienceCount).' credits, but only '.number_format($availableCredits).' credits are available. Buy credits before starting.');

            return;
        }

        $campaign = $campaignService->queueCampaign($campaign, dispatch: false);
        $runtime = app(CampaignRuntimeService::class)->activate($campaign);

        if ($campaign->status === EmailCampaign::STATUS_FAILED && $campaign->sent === 0) {
            session()->flash('error', 'Campaign was created but could not start. Review the campaign details and mail settings.');

            return $this->redirectRoute('client.campaigns.show', ['campaign' => $campaign->id], navigate: true);
        }

        $message = app(CampaignRuntimeService::class)->statusMessage($runtime, 'Send run created.');

        session()->flash('success', $message);

        return $this->redirectRoute('client.campaigns.show', ['campaign' => $campaign->id], navigate: true);
    }

    public function cancelSchedule(int $campaignId): void
    {
        $campaign = $this->ownedCampaign($campaignId);

        if ($campaign->status !== EmailCampaign::STATUS_SCHEDULED) {
            return;
        }

        $campaign->update([
            'status' => EmailCampaign::STATUS_DRAFT,
            'scheduled_at' => null,
            'scheduled_timezone' => null,
        ]);

        session()->flash('success', 'Campaign schedule cancelled.');
    }

    public function render()
    {
        $client = $this->clientProfile();
        $defaultApprovedSender = (string) ($client->approvedBrandFromEmails()->orderBy('from_address')->first()?->from_address ?? $client->mailSetting?->from_address ?? '');
        $smtpConfiguration = $this->smtpConfigurationState($client, $defaultApprovedSender);

        $draftCampaigns = EmailCampaign::query()
            ->where('client_id', $client->id)
            ->where('status', EmailCampaign::STATUS_DRAFT)
            ->with(['template', 'emailList' => fn ($query) => $query->withCount('contacts')])
            ->withCount($this->recipientStatusCounts())
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get()
            ->map($this->mapCampaignAttributes(...));

        $scheduledCampaigns = EmailCampaign::query()
            ->where('client_id', $client->id)
            ->where('status', EmailCampaign::STATUS_SCHEDULED)
            ->with(['template', 'emailList' => fn ($query) => $query->withCount('contacts')])
            ->withCount($this->recipientStatusCounts())
            ->orderBy('scheduled_at')
            ->orderByDesc('updated_at')
            ->get()
            ->map($this->mapCampaignAttributes(...));

        $runningCampaigns = EmailCampaign::query()
            ->where('client_id', $client->id)
            ->whereIn('status', [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING, EmailCampaign::STATUS_PAUSED])
            ->with(['template', 'emailList' => fn ($query) => $query->withCount('contacts')])
            ->withCount($this->recipientStatusCounts())
            ->orderByDesc('created_at')
            ->get()
            ->map($this->mapCampaignAttributes(...));

        $completedCampaigns = EmailCampaign::query()
            ->where('client_id', $client->id)
            ->whereIn('status', [EmailCampaign::STATUS_COMPLETED, EmailCampaign::STATUS_COMPLETED_WITH_ERRORS])
            ->with(['template', 'emailList' => fn ($query) => $query->withCount('contacts')])
            ->withCount($this->recipientStatusCounts())
            ->orderByDesc('last_finished_at')
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'completedPage');
        
        $completedCampaigns->getCollection()->transform($this->mapCampaignAttributes(...));

        return view('livewire.client.campaign-manager', [
            'draftCampaigns' => $draftCampaigns,
            'scheduledCampaigns' => $scheduledCampaigns,
            'runningCampaigns' => $runningCampaigns,
            'completedCampaigns' => $completedCampaigns,
            'smtpConfiguration' => $smtpConfiguration,
        ]);
    }

    protected function mapCampaignAttributes(EmailCampaign $campaign): EmailCampaign
    {
        $campaign->setAttribute('ui_status_label', str($campaign->status)->headline()->value());
        $campaign->setAttribute('ui_status_classes', $this->statusClasses($campaign));

        $sentCount = max((int) $campaign->sent, $this->countAttribute($campaign, 'sent_recipients_count'));
        $pendingCount = $this->countAttribute($campaign, 'pending_recipients_count');
        $failedCount = $this->countAttribute($campaign, 'failed_recipients_count');
        $bouncedCount = $this->countAttribute($campaign, 'bounced_recipients_count');

        if (($sentCount + $pendingCount + $failedCount + $bouncedCount) === 0) {
            $pendingCount = max(0, (int) $campaign->total - (int) $campaign->sent - (int) $campaign->failed_count);
            $failedCount = (int) $campaign->failed_count;
        }

        $campaign->setAttribute('ui_sent_count', $sentCount);
        $campaign->setAttribute('ui_pending_count', $pendingCount);
        $campaign->setAttribute('ui_failed_count', $failedCount);
        $campaign->setAttribute('ui_bounced_count', $bouncedCount);
        $campaign->setAttribute('ui_processed_count', $sentCount + $failedCount + $bouncedCount);
        
        if (empty($campaign->name)) {
            $campaign->setAttribute('ui_name', 'Campaign #' . $campaign->id);
        } else {
            $campaign->setAttribute('ui_name', $campaign->name);
        }

        $campaign->setAttribute('ui_updated_label', $campaign->last_finished_at?->format('Y-m-d H:i')
            ?? $campaign->last_started_at?->format('Y-m-d H:i')
            ?? $campaign->created_at?->format('Y-m-d H:i')
            ?? '-');
        $campaign->setAttribute('ui_audience_lists', app(CampaignService::class)->audienceListsForCampaign($campaign));
        $campaign->setAttribute('ui_audience_label', $campaign->getAttribute('ui_audience_lists')->pluck('name')->implode(', '));
        $campaign->setAttribute('ui_audience_rows', (int) $campaign->getAttribute('ui_audience_lists')->sum('contacts_count'));

        return $campaign;
    }

    protected function recipientStatusCounts(): array
    {
        return [
            'recipients as sent_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_SENT),
            'recipients as pending_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_PENDING),
            'recipients as failed_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_FAILED),
            'recipients as bounced_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_BOUNCED),
        ];
    }

    protected function countAttribute(EmailCampaign $campaign, string $key): int
    {
        return array_key_exists($key, $campaign->getAttributes())
            ? (int) $campaign->getAttribute($key)
            : 0;
    }

    protected function statusClasses(EmailCampaign $campaign): string
    {
        return match ($campaign->status) {
            EmailCampaign::STATUS_SCHEDULED => 'bg-indigo-100 text-indigo-700',
            EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING => 'bg-blue-100 text-blue-700',
            EmailCampaign::STATUS_PAUSED => 'bg-amber-100 text-amber-700',
            EmailCampaign::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
            EmailCampaign::STATUS_COMPLETED_WITH_ERRORS => 'bg-cyan-100 text-cyan-700',
            default => 'bg-rose-100 text-rose-700',
        };
    }

    protected function ownedCampaign(int $campaignId): EmailCampaign
    {
        return EmailCampaign::query()
            ->where('client_id', $this->clientProfile()->id)
            ->findOrFail($campaignId);
    }
}
