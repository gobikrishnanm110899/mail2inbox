<?php

namespace App\Livewire\Client;

use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Client Dashboard | Eamil')]
class Dashboard extends Component
{
    public string $account_name = '';
    public string $organization_name = '';
    public string $account_email = '';
    public string $client_phone = '';
    public string $client_address = '';
    public string $client_gst_number = '';
    public bool $requiresAccountProfile = false;
    public bool $requiresCompanyWorkspace = false;

    public function mount(): void
    {
        $account = $this->accountProfile();
        $this->account_name = (string) $account->name;
        $this->organization_name = (string) ($account->organization ?? '');
        $this->account_email = (string) $account->email;
        $this->client_phone = (string) ($account->phone ?? '');
        $this->client_address = (string) ($account->address ?? '');
        $this->client_gst_number = (string) ($account->gst_number ?? '');
        $this->requiresAccountProfile = ! $this->accountProfileComplete($account);

        $client = $this->clientProfile();
        $this->requiresCompanyWorkspace = $client === null;

        if (! $this->requiresAccountProfile && $this->requiresCompanyWorkspace) {
            session()->flash('error', 'Create your first brand to continue.');
            $this->redirectRoute('client.brands.create', navigate: true);

            return;
        }

        if ($this->requiresCompanyWorkspace) {
            return;
        }

        $client->loadMissing('mailSetting');
    }

    public function saveAccountProfile(): void
    {
        $validated = $this->validate([
            'account_name' => ['required', 'string', 'max:190'],
            'organization_name' => ['required', 'string', 'max:190'],
            'account_email' => ['required', 'email', 'max:190'],
            'client_phone' => ['required', 'string', 'max:40'],
            'client_address' => ['required', 'string', 'max:500'],
            'client_gst_number' => ['nullable', 'string', 'max:40'],
        ]);

        $account = $this->accountProfile();
        $account->update([
            'name' => $validated['account_name'],
            'organization' => $validated['organization_name'],
            'email' => $validated['account_email'],
            'phone' => $validated['client_phone'],
            'address' => $validated['client_address'],
            'gst_number' => $validated['client_gst_number'] ?: null,
        ]);

        $this->requiresAccountProfile = false;
        session()->flash('success', 'Client details saved.');
    }

    public function render()
    {
        $client = $this->clientProfile();

        if (! $client) {
            $account = $this->accountProfile();

            return view('livewire.client.dashboard', [
                'client' => $account,
                'stats' => [
                    'lists' => 0,
                    'templates' => 0,
                    'campaigns' => 0,
                    'sent' => 0,
                    'pending' => 0,
                    'invalid' => 0,
                    'failed' => 0,
                ],
                'companiesSummary' => collect(),
                'recentLists' => collect(),
                'recentCampaigns' => collect(),
                    'workspace' => [
                        'company' => 'No brand yet',
                        'plan' => $account->plan?->name ?? 'Starter pending',
                        'contacts' => '0',
                        'mailer' => strtoupper(config('mail.default')),
                        'active_campaigns' => 0,
                        'delivery_rate' => 0,
                        'audience_quality' => 0,
                        'last_import' => null,
                        'latest_list' => null,
                        'latest_campaign' => null,
                        'latest_campaign_status' => null,
                        'last_updated' => null,
                    ],
                'requiresAccountProfile' => $this->requiresAccountProfile,
                'requiresCompanyWorkspace' => true,
            ]);
        }

        $account = $this->accountProfile();

        $client = $client->loadMissing(['plan', 'mailSetting'])
            ->loadCount(['emailLists', 'emailTemplates', 'emailCampaigns', 'emailContacts']);
        $activeStatuses = $this->activeCampaignStatuses();

        $campaignSummary = $client->emailCampaigns()
            ->selectRaw('COALESCE(SUM(sent), 0) as sent_total')
            ->selectRaw('COALESCE(SUM(failed_count), 0) as failed_total')
            ->selectRaw('COALESCE(SUM(invalid_count), 0) as invalid_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END), 0) as active_total', $activeStatuses)
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN total ELSE 0 END), 0) as active_total_recipients', $activeStatuses)
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN sent ELSE 0 END), 0) as active_sent_recipients', $activeStatuses)
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN failed_count ELSE 0 END), 0) as active_failed_recipients', $activeStatuses)
            ->first();

        $listsCount = (int) ($client->email_lists_count ?? 0);
        $templatesCount = (int) ($client->email_templates_count ?? 0);
        $campaignsCount = (int) ($client->email_campaigns_count ?? 0);
        $contactsCount = (int) ($client->email_contacts_count ?? 0);
        $invalidCount = (int) ($campaignSummary?->invalid_total ?? 0);
        $sentCount = (int) ($campaignSummary?->sent_total ?? 0);
        $failedCount = (int) ($campaignSummary?->failed_total ?? 0);
        $activeCampaignCount = (int) ($campaignSummary?->active_total ?? 0);
        $pendingCount = max(0, (int) ($campaignSummary?->active_total_recipients ?? 0) - (int) ($campaignSummary?->active_sent_recipients ?? 0) - (int) ($campaignSummary?->active_failed_recipients ?? 0));

        $deliveryBase = max(1, $sentCount + $failedCount);
        $audienceBase = max(1, $contactsCount + $invalidCount);
        $recentLists = $client->emailLists()
            ->withCount(['contacts', 'campaigns'])
            ->orderByDesc('updated_at')
            ->take(6)
            ->get();
        $recentCampaigns = $client->emailCampaigns()
            ->with(['template:id,title', 'emailList:id,name'])
            ->latest('updated_at')
            ->take(6)
            ->get();
        $latestList = $recentLists->first();
        $latestCampaign = $recentCampaigns->first();
        $companiesSummary = $this->companySummaries(
            $account,
            [
                'contacts' => $contactsCount,
                'lists' => $listsCount,
                'templates' => $templatesCount,
                'campaigns' => $campaignsCount,
                'sent' => $sentCount,
            ]
        );

        return view('livewire.client.dashboard', [
            'client' => $client,
            'stats' => [
                'lists' => $listsCount,
                'templates' => $templatesCount,
                'campaigns' => $campaignsCount,
                'sent' => $sentCount,
                'pending' => $pendingCount,
                'invalid' => $invalidCount,
                'failed' => $failedCount,
            ],
            'companiesSummary' => $companiesSummary,
            'recentLists' => $recentLists,
            'recentCampaigns' => $recentCampaigns,
            'workspace' => [
                'company' => $client->company_name,
                'plan' => $client->plan?->name ?? 'Starter pending',
                'contacts' => number_format($contactsCount),
                'mailer' => strtoupper($client->mailSetting?->driver ?? config('mail.default')),
                'active_campaigns' => $activeCampaignCount,
                'delivery_rate' => (int) round(($sentCount / $deliveryBase) * 100),
                'audience_quality' => (int) round(($contactsCount / $audienceBase) * 100),
                'last_import' => $latestList?->updated_at?->diffForHumans(),
                'latest_list' => $latestList?->name,
                'latest_campaign' => $latestCampaign?->name ?? ($latestCampaign ? 'Campaign #'.$latestCampaign->id : null),
                'latest_campaign_status' => $latestCampaign?->status,
                'last_updated' => collect([
                    $latestList?->updated_at,
                    $latestCampaign?->updated_at,
                ])->filter()->sortDesc()->first()?->diffForHumans(),
            ],
            'requiresAccountProfile' => $this->requiresAccountProfile,
            'requiresCompanyWorkspace' => $this->requiresCompanyWorkspace,
        ]);
    }

    protected function activeCampaignStatuses(): array
    {
        return [
            EmailCampaign::STATUS_QUEUED,
            EmailCampaign::STATUS_PROCESSING,
            EmailCampaign::STATUS_PAUSED,
        ];
    }

    protected function companySummaries(Client $account, array $totals): Collection
    {
        $companies = $account->companyProfiles()
            ->with('plan')
            ->withCount(['emailContacts', 'emailLists', 'emailTemplates', 'emailCampaigns'])
            ->orderBy('name')
            ->get();

        if ($companies->isEmpty()) {
            return collect();
        }

        $campaignAggregates = EmailCampaign::query()
            ->selectRaw('client_id')
            ->selectRaw('COALESCE(SUM(sent), 0) as sent_total')
            ->selectRaw('COALESCE(SUM(failed_count), 0) as failed_total')
            ->selectRaw('COALESCE(SUM(invalid_count), 0) as invalid_total')
            ->groupBy('client_id')
            ->get()
            ->keyBy('client_id');

        $contactsTotal = max(1, (int) ($totals['contacts'] ?? 0));
        $campaignsTotal = max(1, (int) ($totals['campaigns'] ?? 0));
        $sentTotal = max(1, (int) ($totals['sent'] ?? 0));

        return $companies->map(function (Company $company) use ($campaignAggregates, $contactsTotal, $campaignsTotal, $sentTotal) {
            $aggregate = $campaignAggregates->get($company->id);
            $contacts = (int) ($company->email_contacts_count ?? 0);
            $campaigns = (int) ($company->email_campaigns_count ?? 0);
            $sent = (int) ($aggregate?->sent_total ?? 0);
            $failed = (int) ($aggregate?->failed_total ?? 0);
            $invalid = (int) ($aggregate?->invalid_total ?? 0);
            $deliveryBase = max(1, $sent + $failed);

            return [
                'id' => $company->id,
                'name' => $company->company_name ?: $company->name,
                'contact_person' => $company->contact_person ?: $company->name,
                'email' => $company->company_email ?: $company->email,
                'plan' => $company->plan?->name ?? 'No plan',
                'credits' => (int) ($company->credits ?? 0),
                'contacts' => $contacts,
                'lists' => (int) ($company->email_lists_count ?? 0),
                'templates' => (int) ($company->email_templates_count ?? 0),
                'campaigns' => $campaigns,
                'sent' => $sent,
                'failed' => $failed,
                'invalid' => $invalid,
                'delivery_rate' => (int) round(($sent / $deliveryBase) * 100),
                'contact_share' => (int) round(($contacts / $contactsTotal) * 100),
                'campaign_share' => (int) round(($campaigns / $campaignsTotal) * 100),
                'sent_share' => (int) round(($sent / $sentTotal) * 100),
                'is_active' => (int) $company->id === (int) (session('active_company_id') ?: 0),
            ];
        });
    }

    protected function clientProfile(): ?Company
    {
        $account = $this->accountProfile();

        return $account->companyProfiles()
            ->whereKey((int) (session('active_company_id') ?: 0))
            ->first()
            ?: $account->companyProfiles()->orderBy('id')->first();
    }

    protected function accountProfileComplete(Client $account): bool
    {
        foreach (['name', 'organization', 'email', 'phone', 'address'] as $field) {
            if (blank($account->{$field} ?? null)) {
                return false;
            }
        }

        return true;
    }

    protected function accountProfile(): Client
    {
        return auth('client')->user();
    }
}
