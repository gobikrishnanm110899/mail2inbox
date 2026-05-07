<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Livewire\Client\Concerns\InteractsWithSmtpConfiguration;
use App\Livewire\Client\Forms\CampaignLaunchForm;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Services\CampaignService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Create Campaign | Eamil')]
class CampaignLauncher extends Component
{
    use HasClientProfile;
    use InteractsWithSmtpConfiguration;

    public CampaignLaunchForm $launchForm;
    public ?int $campaignId = null;

    public function mount(?int $campaign = null): void
    {
        $client = $this->clientProfile();
        $scheduleTimezone = (string) config('app.schedule_timezone', 'Asia/Kolkata');

        if ($campaign === null) {
            $this->launchForm->campaignName = 'Campaign '.now($scheduleTimezone)->format('M j, Y H:i');
            $this->launchForm->fromAddress = (string) ($this->approvedSenderEmails($client)->first()?->from_address ?? '');

            return;
        }

        $storedCampaign = $this->ownedCampaign($campaign);

        if (in_array($storedCampaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING, EmailCampaign::STATUS_PAUSED], true)) {
            abort(403, 'Active campaigns cannot be edited.');
        }

        $this->campaignId = $storedCampaign->id;
        $scheduleTimezone = (string) ($storedCampaign->scheduled_timezone ?: $scheduleTimezone);
        $this->launchForm->campaignName = (string) ($storedCampaign->name ?: 'Campaign '.now($scheduleTimezone)->format('M j, Y H:i'));
        $this->launchForm->templateId = $storedCampaign->template_id;
        $this->launchForm->fromAddress = (string) ($storedCampaign->from_address ?: $this->approvedSenderEmails($client)->first()?->from_address ?? '');
        $this->launchForm->listIds = $storedCampaign->audienceListIds();
        $this->launchForm->launchBatchSize = (int) ($storedCampaign->batch_size ?: CampaignService::SEND_BATCH_SIZE);
        $this->launchForm->sendMode = $storedCampaign->status === EmailCampaign::STATUS_SCHEDULED ? 'scheduled' : 'manual';
        $this->launchForm->scheduledDate = $storedCampaign->scheduled_at ? $storedCampaign->scheduled_at->timezone($scheduleTimezone)->format('Y-m-d') : '';
        $this->launchForm->scheduledTime = $storedCampaign->scheduled_at ? $storedCampaign->scheduled_at->timezone($scheduleTimezone)->format('H:i') : '';
    }

    public function saveDraft()
    {
        $client = $this->clientProfile();
        $validated = $this->launchForm->validateFor($client);
        $audienceCount = $this->selectedAudienceCount($validated['listIds']);
        $availableCredits = $this->availableCredits($client);

        if ($audienceCount > $availableCredits) {
            $message = 'Selected audience needs '.number_format($audienceCount).' credits, but only '.number_format($availableCredits).' credits are available.';
            $this->addError('launchForm.listIds', $message);
            session()->flash('error', $message);

            return null;
        }

        $campaign = $this->campaignId ? $this->ownedCampaign($this->campaignId) : new EmailCampaign();

        if ($campaign->exists) {
            $campaign->recipients()->delete();
        }

        $scheduledAt = $this->launchForm->scheduledAt();
        $isScheduled = ($validated['sendMode'] ?? 'manual') === 'scheduled' && $scheduledAt !== null;
        $scheduleTimezone = config('app.schedule_timezone', 'Asia/Kolkata');

        $campaign->fill([
            'client_id' => $client->id,
            'name' => trim((string) $validated['campaignName']),
            'from_address' => strtolower(trim((string) $validated['fromAddress'])),
            'template_id' => (int) $validated['templateId'],
            'list_id' => (int) collect($validated['listIds'])->map(fn ($id): int => (int) $id)->filter()->first(),
            'list_ids' => array_values(array_unique(array_map(fn ($id): int => (int) $id, $validated['listIds']))),
            'status' => $isScheduled ? EmailCampaign::STATUS_SCHEDULED : EmailCampaign::STATUS_DRAFT,
            'total' => 0,
            'sent' => 0,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => (int) $validated['launchBatchSize'],
            'scheduled_at' => $isScheduled ? $scheduledAt->copy()->utc() : null,
            'scheduled_timezone' => $isScheduled ? $scheduleTimezone : null,
            'last_started_at' => null,
            'last_finished_at' => null,
        ]);
        $campaign->save();
        $this->campaignId = $campaign->id;

        return redirect()
            ->route('client.campaigns')
            ->with('success', $isScheduled
                ? 'Campaign scheduled for '.$scheduledAt->format('d M Y, h:i A').'.'
                : ($campaign->wasRecentlyCreated ? 'Campaign draft saved.' : 'Campaign draft updated.'));
    }

    public function render()
    {
        $client = $this->clientProfile();
        $client->loadMissing(['mailSetting', 'brandFromEmails']);
        $templates = $client->emailTemplates()
            ->select(['id', 'title', 'subject'])
            ->orderBy('title')
            ->get();
        $lists = $client->emailLists()
            ->select(['id', 'company_id', 'name'])
            ->withCount('contacts')
            ->orderBy('name')
            ->get();

        return view('livewire.client.campaign-launcher', [
            'editingCampaign' => $this->campaignId ? $this->ownedCampaign($this->campaignId) : null,
            'templates' => $templates,
            'lists' => $lists,
            'availableCredits' => $this->availableCredits($client),
            'selectedAudienceCount' => $this->selectedAudienceCount($this->launchForm->listIds),
            'brandDomain' => (string) ($client->mailSetting?->domain_name ?: ''),
            'senderEmails' => $client->brandFromEmails->sortBy('from_address')->values(),
            'smtpConfiguration' => $this->smtpConfigurationState($client, (string) ($client->approvedBrandFromEmails()->orderBy('from_address')->first()?->from_address ?? '')),
            'minScheduleDate' => now(config('app.schedule_timezone', 'Asia/Kolkata'))->format('Y-m-d'),
        ]);
    }

    protected function approvedSenderEmails(Company $client)
    {
        return $client->brandFromEmails()
            ->where('is_approved', true)
            ->orderBy('from_address')
            ->get();
    }

    protected function selectedAudienceCount(array $listIds): int
    {
        $ids = collect($listIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return 0;
        }

        return EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->whereHas('emailLists', fn ($query) => $query->whereIn('lists.id', $ids))
            ->distinct('contacts.id')
            ->count('contacts.id');
    }

    protected function availableCredits(Company $client): int
    {
        return (int) ($client->account?->credits ?? 0);
    }

    protected function ownedCampaign(int $campaignId): EmailCampaign
    {
        return EmailCampaign::query()
            ->where('client_id', $this->clientProfile()->id)
            ->findOrFail($campaignId);
    }
}
