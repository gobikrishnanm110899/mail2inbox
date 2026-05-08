<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\BuildsClientWorkspaceSummaries;
use App\Livewire\Admin\Concerns\QueriesClientWorkspaceData;
use App\Livewire\Admin\Concerns\ExportsClientWorkspaceData;
use App\Models\AdminSmtpCredential;
use App\Models\Client;
use App\Models\BrandFromEmail;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Import;
use App\Models\Invoice;
use App\Models\MailSetting;
use App\Models\UnsubscribeLog;
use App\Services\EmailService;
use App\Traits\HasPagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

#[Layout('layouts.admin')]
#[Title('Client Workspace | Eamil')]
class ClientWorkspace extends Component
{
    use HasPagination;
    use BuildsClientWorkspaceSummaries;
    use QueriesClientWorkspaceData;
    use ExportsClientWorkspaceData;

    public int $clientId;
    #[Url(as: 'company', history: true)]
    public ?int $selectedCompanyId = null;
    #[Url(history: true)]
    public string $section = 'companies';
    #[Url(as: 'audiencePage', history: true)]
    public string $audiencePage = 'contacts';
    #[Url(as: 'campaignPage', history: true)]
    public string $campaignPage = 'recipients';
    public string $audienceSearch = '';
    public string $templateSearch = '';
    public string $campaignStatusFilter = '';
    public string $unsubscribeSearch = '';
    public string $unsubscribeCompanyFilter = '';
    #[Url(as: 'campaign', history: true)]
    public ?int $selectedCampaignId = null;
    public ?int $selectedTemplateId = null;
    public string $recipientStatusFilter = 'bounced';
    public string $recipientSearch = '';
    public ?int $smtpCredentialId = null;
    public string $smtpProvider = 'zeptomail';
    public string $smtpHost = 'smtp.zeptomail.in';
    public string $smtpPort = '587';
    public string $smtpUsername = 'emailapikey';
    public string $smtpPassword = '';
    public string $smtpEncryption = 'tls';
    public string $smtpFromAddress = '';
    public string $smtpFromName = '';
    public string $smtpTestEmail = '';
    public ?int $smtpTestFromEmailId = null;
    public string $smtpTestFromAddress = '';
    public bool $showSmtpTestModal = false;
    public bool $smtpTestEmailSent = false;
    public bool $showSmtpPassword = false;
    public bool $showWorkspaceBrandModal = false;
    public string $workspaceBrandModalMode = 'create';
    public ?int $editingWorkspaceBrandId = null;
    public string $workspaceBrandName = '';
    public string $workspaceBrandDomain = '';
    public array $workspaceBrandFromEmailNames = ['support'];

    public function mount(int $clientId): void
    {
        $this->clientId = $clientId;
        $selectedClient = Client::query()->findOrFail($clientId);
        $companyIds = $this->accountCompanyIds($selectedClient);
        $requestedSection = (string) request()->query('section', '');
        $requestedAudiencePage = (string) request()->query('audiencePage', '');
        $requestedCampaignPage = (string) request()->query('campaignPage', '');
        $requestedCompanyId = (int) request()->query('company', 0);
        $requestedCampaignId = (int) request()->query('campaign', 0);

        if ($requestedCompanyId > 0 && $companyIds->contains($requestedCompanyId)) {
            $this->selectedCompanyId = $requestedCompanyId;
        } elseif ($companyIds->count() === 1) {
            $this->selectedCompanyId = (int) ($companyIds->first() ?: 0) ?: null;
        }

        if ($this->mustSelectCompanyFirst($companyIds)) {
            $this->section = 'companies';
            $this->audiencePage = 'contacts';
        } elseif ($requestedSection !== '' && in_array($requestedSection, $this->sections(), true)) {
            $this->section = $requestedSection;
        } elseif ($companyIds->count() === 1) {
            $this->section = 'audience';
            $this->audiencePage = 'contacts';
        } else {
            $this->section = 'companies';
        }

        if ($requestedAudiencePage !== '' && in_array($requestedAudiencePage, $this->audiencePages(), true)) {
            $this->audiencePage = $requestedAudiencePage;
        }

        if ($requestedCampaignPage !== '' && in_array($requestedCampaignPage, $this->campaignPages(), true)) {
            $this->campaignPage = $requestedCampaignPage;
        }

        $workspaceCompanyIds = $this->workspaceCompanyIds($selectedClient, $companyIds);

        $latestCampaignId = EmailCampaign::query()
            ->whereIn('client_id', $workspaceCompanyIds)
            ->latest()
            ->value('id');

        if ($requestedCampaignId > 0) {
            $this->selectedCampaignId = EmailCampaign::query()
                ->whereIn('client_id', $workspaceCompanyIds)
                ->whereKey($requestedCampaignId)
                ->value('id');
        }

        $this->selectedCampaignId ??= $latestCampaignId;
        $this->unsubscribeCompanyFilter = (string) ($this->selectedCompanyId ?: ($companyIds->first() ?? ''));
        $this->loadSelectedCompanySmtpForm();
    }

    public function setSection(string $section): void
    {
        if (! in_array($section, $this->sections(), true)) {
            return;
        }

        if ($section !== 'companies' && $this->mustSelectCompanyFirst()) {
            $this->section = 'companies';

            return;
        }

        $this->section = $section;
        $this->resetWorkspacePages();

        if (in_array($section, ['brand', 'smtp'], true)) {
            $this->loadSelectedCompanySmtpForm();
        }
    }

    public function setAudiencePage(string $page): void
    {
        if (! in_array($page, $this->audiencePages(), true)) {
            return;
        }

        if ($this->mustSelectCompanyFirst()) {
            $this->section = 'companies';

            return;
        }

        $this->audiencePage = $page;
        $this->resetPage('contactsPage');
        $this->resetPage('listsPage');
    }

    public function setCampaignPage(string $page): void
    {
        if (! in_array($page, $this->campaignPages(), true)) {
            return;
        }

        if ($this->mustSelectCompanyFirst()) {
            $this->section = 'companies';

            return;
        }

        $this->campaignPage = $page;
        $this->resetPage('campaignsPage');
        $this->resetPage('recipientsPage');
    }

    public function selectCampaign(int $campaignId): void
    {
        $client = $this->client();

        EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->findOrFail($campaignId);

        $this->selectedCampaignId = $campaignId;
        $this->recipientStatusFilter = 'bounced';
        $this->recipientSearch = '';
        $this->section = 'campaigns';
        $this->campaignPage = 'selected';
    }

    public function previewTemplate(int $templateId): void
    {
        $client = $this->client();

        EmailTemplate::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->findOrFail($templateId);

        $this->selectedTemplateId = $templateId;
    }

    public function closeTemplatePreview(): void
    {
        $this->selectedTemplateId = null;
    }

    public function toggleSmtpPasswordVisibility(): void
    {
        $this->showSmtpPassword = ! $this->showSmtpPassword;
    }

    public function openBrandSmtpTestModal(int $fromEmailId): void
    {
        $client = $this->client();
        $brand = $this->selectedCompany($client);

        abort_unless($brand, 404);

        $fromEmail = BrandFromEmail::query()
            ->where('brand_id', $brand->id)
            ->findOrFail($fromEmailId);

        $this->smtpTestFromEmailId = $fromEmail->id;
        $this->smtpTestFromAddress = strtolower(trim((string) $fromEmail->from_address));
        $this->smtpTestEmail = $this->smtpTestFromAddress ?: (string) $client->email;
        $this->smtpTestEmailSent = false;
        $this->showSmtpTestModal = true;
    }

    public function closeBrandSmtpTestModal(): void
    {
        $this->showSmtpTestModal = false;
        $this->smtpTestEmailSent = false;
    }

    public function sendBrandSmtpTestEmail(): void
    {
        $client = $this->client();
        $brand = $this->selectedCompany($client);

        abort_unless($brand, 404);

        $validated = $this->validate([
            'smtpTestEmail' => ['required', 'email', 'max:190'],
            'smtpTestFromAddress' => ['required', 'email', 'max:190'],
        ]);

        $brand->loadMissing('mailSetting.activeSmtpCredential');

        if (! $brand->mailSetting?->activeSmtpCredential) {
            session()->flash('error', 'Save Brand SMTP before sending a test email.');

            return;
        }

        $smtpDomain = $brand->mailSetting?->domain_name ?: $this->domainFromEmail((string) $brand->mailSetting?->activeSmtpCredential?->from_address);
        $fromAddress = strtolower(trim((string) $validated['smtpTestFromAddress']));
        $fromDomain = $this->domainFromEmail($fromAddress);

        if ($smtpDomain && $fromDomain && strtolower($smtpDomain) !== strtolower($fromDomain)) {
            $this->addError('smtpTestFromAddress', 'Sender domain must match this brand SMTP domain.');

            return;
        }

        $response = app(EmailService::class)->sendTestEmail(
            $brand,
            strtolower(trim((string) $validated['smtpTestEmail'])),
            $fromAddress,
        );

        $this->smtpTestEmailSent = $response['ok'];
        $this->showSmtpTestModal = false;

        session()->flash(
            $response['ok'] ? 'success' : 'error',
            $response['ok']
                ? 'Test email sent to '.$validated['smtpTestEmail'].'.'
                : 'Test email failed for '.$validated['smtpTestEmail'].': '.($response['data']['response'] ?? $response['message'])
        );
    }

    public function setRecipientStatus(string $status): void
    {
        if (! in_array($status, ['all', 'sent', 'bounced'], true)) {
            return;
        }

        $this->recipientStatusFilter = $status;
        $this->resetPage('recipientsPage');
    }

    public function showCompanyUnsubscribes(int $companyId): void
    {
        $client = $this->client();

        abort_unless($this->accountCompanyIds($client)->contains($companyId), 404);

        $this->selectedCompanyId = $companyId;
        $this->unsubscribeCompanyFilter = (string) $companyId;
        $this->unsubscribeSearch = '';
        $this->section = 'unsubscribed';
        $this->resetPage('unsubscribesPage');
    }

    public function openCompanyContacts(int $companyId)
    {
        $client = $this->client();

        abort_unless($this->accountCompanyIds($client)->contains($companyId), 404);

        return $this->redirectRoute('admin.clients.show', [
            'clientId' => $this->clientId,
            'section' => 'audience',
            'audiencePage' => 'contacts',
            'company' => $companyId,
        ], navigate: true);
    }

    public function openCompanyBrandView(int $companyId)
    {
        $client = $this->client();

        abort_unless($this->accountCompanyIds($client)->contains($companyId), 404);

        return $this->redirectRoute('admin.clients.show', [
            'clientId' => $this->clientId,
            'section' => 'brand',
            'company' => $companyId,
        ], navigate: true);
    }

    public function openCreateWorkspaceBrandModal(): void
    {
        $this->resetWorkspaceBrandForm();
        $this->workspaceBrandModalMode = 'create';
        $this->showWorkspaceBrandModal = true;
    }

    public function openEditWorkspaceBrandModal(int $companyId): void
    {
        $client = $this->client();
        abort_unless($this->accountCompanyIds($client)->contains($companyId), 404);

        $brand = Company::query()
            ->where('client_id', $client->id)
            ->with(['brandFromEmails', 'mailSetting'])
            ->findOrFail($companyId);

        $this->resetWorkspaceBrandForm();
        $this->workspaceBrandModalMode = 'edit';
        $this->editingWorkspaceBrandId = $brand->id;
        $this->workspaceBrandName = (string) ($brand->company_name ?: $brand->name);
        $this->workspaceBrandDomain = $this->normalizedDomain((string) ($brand->mailSetting?->domain_name ?: $this->domainFromEmail((string) $brand->email)));
        $this->workspaceBrandFromEmailNames = $brand->brandFromEmails
            ->pluck('local_part')
            ->filter(fn ($value) => filled($value))
            ->values()
            ->all();

        if ($this->workspaceBrandFromEmailNames === []) {
            $this->workspaceBrandFromEmailNames = [$this->localPartFromEmail((string) $brand->email) ?: 'support'];
        }

        $this->showWorkspaceBrandModal = true;
    }

    public function closeWorkspaceBrandModal(): void
    {
        $this->showWorkspaceBrandModal = false;
        $this->resetWorkspaceBrandForm();
        $this->resetValidation();
    }

    public function addWorkspaceBrandFromEmail(): void
    {
        $this->workspaceBrandFromEmailNames[] = '';
    }

    public function removeWorkspaceBrandFromEmail(int $index): void
    {
        if (count($this->workspaceBrandFromEmailNames) <= 1) {
            $this->workspaceBrandFromEmailNames = ['support'];

            return;
        }

        unset($this->workspaceBrandFromEmailNames[$index]);
        $this->workspaceBrandFromEmailNames = array_values($this->workspaceBrandFromEmailNames);
    }

    public function updatedWorkspaceBrandDomain(string $value): void
    {
        $normalized = $this->normalizedDomain($value);

        if ($this->workspaceBrandDomain !== $normalized) {
            $this->workspaceBrandDomain = $normalized;
        }
    }

    public function saveWorkspaceBrand(): void
    {
        $client = $this->client();
        $this->workspaceBrandDomain = $this->normalizedDomain($this->workspaceBrandDomain);
        $validated = $this->validate($this->workspaceBrandRules());
        $domain = $this->normalizedDomain($validated['workspaceBrandDomain']);
        $localParts = $this->normalizedFromEmailNames($validated['workspaceBrandFromEmailNames']);
        $primaryFromAddress = $this->composeFromAddress($localParts[0], $domain);

        DB::transaction(function () use ($client, $validated, $domain, $localParts, $primaryFromAddress): void {
            if ($this->workspaceBrandModalMode === 'edit') {
                $brand = Company::query()
                    ->where('client_id', $client->id)
                    ->findOrFail((int) $this->editingWorkspaceBrandId);

                $brand->update([
                    'name' => $validated['workspaceBrandName'],
                    'email' => $primaryFromAddress,
                ]);
            } else {
                $brand = Company::query()->create([
                    'client_id' => $client->id,
                    'credits' => (int) ($client->credits ?? 0),
                    'plan_id' => $client->plan_id,
                    'name' => $validated['workspaceBrandName'],
                    'email' => $primaryFromAddress,
                    'contact_person' => $client->name,
                    'phone' => $client->phone,
                    'address' => $client->address,
                    'timezone' => $client->timezone ?: config('app.timezone'),
                    'status' => 'active',
                    'is_approved' => true,
                ]);
            }

            $this->syncWorkspaceBrandFromEmails($brand, $domain, $localParts);

            MailSetting::query()->updateOrCreate(
                ['client_id' => $brand->id],
                [
                    'driver' => 'smtp',
                    'from_address' => $primaryFromAddress,
                    'domain_name' => $domain,
                ]
            );
        });

        session()->flash('success', $this->workspaceBrandModalMode === 'edit' ? 'Brand updated.' : 'Brand created.');
        $this->closeWorkspaceBrandModal();
    }

    public function toggleCompanyApproval(int $companyId): void
    {
        $client = $this->client();
        abort_unless($this->accountCompanyIds($client)->contains($companyId), 404);

        $company = Company::query()
            ->where('client_id', $client->id)
            ->findOrFail($companyId);

        $company->update([
            'is_approved' => ! (bool) $company->is_approved,
        ]);

        session()->flash('success', $company->is_approved
            ? 'Brand approved.'
            : 'Brand approval removed.');
    }

    public function toggleBrandFromEmailApproval(int $companyId, int $fromEmailId): void
    {
        $client = $this->client();
        abort_unless($this->accountCompanyIds($client)->contains($companyId), 404);

        $brand = Company::query()
            ->where('client_id', $client->id)
            ->findOrFail($companyId);

        $fromEmail = BrandFromEmail::query()
            ->where('brand_id', $brand->id)
            ->findOrFail($fromEmailId);

        $fromEmail->update([
            'is_approved' => ! (bool) $fromEmail->is_approved,
        ]);

        session()->flash('success', $fromEmail->is_approved
            ? 'Brand sender email approved.'
            : 'Brand sender email approval removed.');
    }

    public function saveBrandSmtpCredential(): void
    {
        $client = $this->client();
        $brand = $this->selectedCompany($client);

        abort_unless($brand, 404);

        $allowedFromEmails = $this->brandSmtpFromEmailOptions($brand)->map(fn (string $email): string => strtolower($email));

        $this->validate([
            'smtpProvider' => ['required', 'in:zeptomail,amazon_ses,sendgrid,mailgun,gmail,custom'],
            'smtpHost' => ['required', 'string', 'max:190'],
            'smtpPort' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtpUsername' => ['required', 'string', 'max:190'],
            'smtpPassword' => ['required', 'string', 'max:500'],
            'smtpEncryption' => ['required', 'in:tls,ssl'],
            'smtpFromAddress' => ['required', 'email', 'max:190'],
            'smtpFromName' => ['nullable', 'string', 'max:190'],
        ]);

        if ($allowedFromEmails->isNotEmpty() && ! $allowedFromEmails->contains(strtolower(trim($this->smtpFromAddress)))) {
            $this->addError('smtpFromAddress', 'Choose a sender email saved under this brand.');

            return;
        }

        $smtpDomain = $this->domainFromEmail($this->smtpFromAddress);
        $brandSenderDomains = $brand->brandFromEmails
            ->pluck('from_address')
            ->filter()
            ->map(fn (string $email): ?string => $this->domainFromEmail($email))
            ->filter()
            ->unique()
            ->values();

        if (! $smtpDomain || ($brandSenderDomains->isNotEmpty() && ! $brandSenderDomains->contains($smtpDomain))) {
            $this->addError('smtpFromAddress', 'Sender domain must match this brand sender domain.');

            return;
        }

        if ($brandSenderDomains->count() > 1) {
            $this->addError('smtpFromAddress', 'All sender emails for one brand SMTP setup must use the same domain.');

            return;
        }

        $existing = $this->brandSmtpCredential($brand);
        $password = trim($this->smtpPassword);

        if ($password === '') {
            $this->addError('smtpPassword', 'SMTP token is required.');

            return;
        }

        if ($this->isMaskedSmtpPassword($password)) {
            $this->addError('smtpPassword', 'Enter the real SMTP token.');

            return;
        }

        $usesMailboxBounceScan = $this->smtpProvider === 'gmail';

        $data = [
            'client_id' => $brand->id,
            'label' => $this->smtpProviderLabel($this->smtpProvider).' SMTP',
            'host' => trim($this->smtpHost),
            'port' => (int) $this->smtpPort,
            'username' => strtolower(trim($this->smtpUsername)),
            'encryption' => $this->smtpEncryption,
            'imap_host' => $usesMailboxBounceScan ? 'imap.gmail.com' : null,
            'imap_port' => $usesMailboxBounceScan ? 993 : null,
            'imap_encryption' => $usesMailboxBounceScan ? 'ssl' : null,
            'imap_username' => $usesMailboxBounceScan ? strtolower(trim($this->smtpUsername)) : null,
            'imap_password' => $usesMailboxBounceScan ? $password : null,
            'imap_folder' => 'INBOX',
            'imap_enabled' => $usesMailboxBounceScan,
            'from_address' => strtolower(trim($this->smtpFromAddress)),
            'from_name' => trim($this->smtpFromName) ?: ($brand->company_name ?: $brand->name ?: 'Eamil'),
            'is_active' => true,
            'sort_order' => 1,
        ];

        $data['password'] = $password;

        if ($existing) {
            $existing->update($data);
            $credential = $existing->fresh();
        } else {
            $credential = AdminSmtpCredential::query()->create($data);
        }

        MailSetting::query()->updateOrCreate(
            ['client_id' => $brand->id],
            [
                'driver' => 'smtp',
                'from_address' => $data['from_address'],
                'from_name' => $data['from_name'],
                'domain_name' => $smtpDomain,
                'active_smtp_credential_id' => $credential->id,
                'config' => [
                    'provider' => $this->smtpProvider,
                    'webhook_provider' => $this->smtpProviderWebhookType($this->smtpProvider),
                ],
            ],
        );

        $this->smtpCredentialId = $credential->id;
        $this->smtpPassword = (string) $credential->password;
        $this->showSmtpPassword = false;

        session()->flash('success', $this->smtpProviderLabel($this->smtpProvider).' SMTP saved. Bounce handling is set to '.$this->smtpProviderBounceMethodLabel($this->smtpProvider).'.');
    }

    public function updatedSmtpProvider(string $provider): void
    {
        $preset = $this->smtpProviderPresets()[$provider] ?? $this->smtpProviderPresets()['custom'];

        if ($preset['host'] !== '') {
            $this->smtpHost = $preset['host'];
        }

        if ($preset['port'] !== '') {
            $this->smtpPort = (string) $preset['port'];
        }

        if ($preset['username'] !== '') {
            $this->smtpUsername = $preset['username'];
        }

        if ($preset['encryption'] !== '') {
            $this->smtpEncryption = $preset['encryption'];
        }
    }

    public function updatingAudienceSearch(): void
    {
        $this->resetPage('contactsPage');
        $this->resetPage('listsPage');
    }

    public function updatingTemplateSearch(): void
    {
        $this->resetPage('templatesPage');
    }

    public function updatingCampaignStatusFilter(): void
    {
        $this->resetPage('campaignsPage');
    }

    public function updatingHistorySearch(): void
    {
        $this->resetPage('logsPage');
    }

    public function updatingHistoryStatusFilter(): void
    {
        $this->resetPage('logsPage');
    }

    public function updatingHistoryCampaignFilter(): void
    {
        $this->resetPage('logsPage');
    }

    public function updatingUnsubscribeSearch(): void
    {
        $this->resetPage('unsubscribesPage');
    }

    public function updatingUnsubscribeCompanyFilter(): void
    {
        $this->resetPage('unsubscribesPage');
    }

    public function updatingRecipientSearch(): void
    {
        $this->resetPage('recipientsPage');
    }

    protected function resetWorkspacePages(): void
    {
        foreach ([
            'contactsPage',
            'listsPage',
            'templatesPage',
            'campaignsPage',
            'recipientsPage',
            'logsPage',
            'unsubscribesPage',
        ] as $pageName) {
            $this->resetPage($pageName);
        }
    }

    public function render()
    {
        $client = $this->client();
        $selectedCompany = $this->selectedCompany($client);
        $delivery = $this->deliverySummary($client);
        $selectedCampaign = $this->selectedCampaign($client);
        $selectedTemplate = $this->selectedTemplate($client);
        $recipientStats = $selectedCampaign ? $this->recipientStats($selectedCampaign) : null;
        $requiresCompanySelection = $this->requiresCompanySelection($client);

        return view('livewire.admin.client-workspace', [
            'client' => $client,
            'selectedCompany' => $selectedCompany,
            'requiresCompanySelection' => $requiresCompanySelection,
            'sections' => $this->sections(),
            'companies' => $this->companies($client),
            'stats' => $this->workspaceStats($client, $delivery),
            'audienceSummary' => $this->section === 'audience' ? $this->audienceSummary($client) : [],
            'listSummary' => $this->section === 'audience' ? $this->listSummary($client) : [],
            'importSummary' => $this->section === 'audience' ? $this->importSummary($client) : [],
            'audienceLists' => $this->section === 'audience' ? $this->audienceLists($client) : null,
            'campaignSummary' => $this->section === 'campaigns' ? $this->campaignSummary($client, $delivery) : [],
            'unsubscribeSummary' => $this->section === 'unsubscribed' ? $this->unsubscribeSummary($client) : [],
            'delivery' => $delivery,
            'campaignStatusCounts' => $this->campaignStatusCounts($client),
            'events' => $this->workspaceEvents($client),
            'recentLists' => $this->recentLists($client),
            'recentCampaigns' => $this->recentCampaigns($client),
            'campaigns' => $this->section === 'campaigns' ? $this->campaignsQuery($client)->paginate(10, ['*'], 'campaignsPage') : null,
            'recentInvoices' => $this->recentInvoices($client),
            'recentTemplates' => $this->recentTemplates($client),
            'templates' => $this->section === 'templates' ? $this->templatesQuery($client)->paginate(8, ['*'], 'templatesPage') : null,
            'selectedCampaign' => $selectedCampaign,
            'selectedTemplate' => $selectedTemplate,
            'recipientStats' => $recipientStats,
            'recipientLogs' => $this->section === 'campaigns' && $this->campaignPage === 'recipients' && $selectedCampaign
                ? $this->recipientsQuery($selectedCampaign, trim($this->recipientSearch))->paginate(20, ['*'], 'recipientsPage')
                : null,
            'unsubscribes' => $this->section === 'unsubscribed' ? $this->unsubscribesQuery($client)->paginate(10, ['*'], 'unsubscribesPage') : null,
            'profileComplete' => $this->profileComplete($client),
            'zeptoWebhookUrl' => route('webhooks.zeptomail'),
            'genericWebhookUrl' => route('webhooks.email-provider', ['provider' => $this->smtpProviderWebhookType($this->smtpProvider)]),
            'smtpProviderPresets' => $this->smtpProviderPresets(),
            'activeSmtpProviderPreset' => $this->smtpProviderPresets()[$this->smtpProvider] ?? $this->smtpProviderPresets()['custom'],
        ]);
    }

    protected function client(): Client
    {
        $client = Client::query()
            ->with(['plan', 'mailSetting.activeSmtpCredential', 'primaryCompany.plan'])
            ->findOrFail($this->clientId);

        $accountCompanyIds = $this->accountCompanyIds($client);
        $companyIds = $this->workspaceCompanyIds($client, $accountCompanyIds);
        $primaryCompany = $this->selectedCompany($client) ?: $client->primaryCompany;

        $client->setAttribute('company_name', $primaryCompany?->company_name ?: $client->name);
        $client->setAttribute('company_email', $primaryCompany?->company_email);
        $client->setAttribute('company_contact_person', $primaryCompany?->contact_person);
        $client->setAttribute('company_phone', $primaryCompany?->phone);
        $client->setAttribute('company_address', $primaryCompany?->address);
        $client->setAttribute('company_pincode', $primaryCompany?->pincode);
        $client->setAttribute('status', $primaryCompany?->status ?: 'active');
        $client->setAttribute('credits', (int) Company::query()->whereIn('id', $companyIds)->sum('credits'));

        $client->setAttribute('account_companies_count', $accountCompanyIds->count());
        $client->setAttribute('email_contacts_count', EmailContact::query()->whereIn('company_id', $companyIds)->count());
        $client->setAttribute('email_lists_count', EmailList::query()->whereIn('company_id', $companyIds)->count());
        $client->setAttribute('email_templates_count', EmailTemplate::query()->whereIn('client_id', $companyIds)->count());
        $client->setAttribute('email_campaigns_count', EmailCampaign::query()->whereIn('client_id', $companyIds)->count());
        $client->setAttribute('invoices_count', Invoice::query()->whereIn('client_id', $companyIds)->count());
        $client->setAttribute('pending_invoices_count', Invoice::query()
            ->whereIn('client_id', $companyIds)
            ->where('status', 'pending')
            ->count());

        return $client;
    }

    protected function sections(): array
    {
        return [
            'companies',
            'brand',
            'smtp',
            'audience',
            'templates',
            'campaigns',
            'unsubscribed',
        ];
    }

    protected function audiencePages(): array
    {
        return [
            'contacts',
            'lists',
            'imports',
        ];
    }

    protected function campaignPages(): array
    {
        return [
            'runs',
            'selected',
            'recipients',
        ];
    }

    protected function accountCompanyIds(Client $client): Collection
    {
        return Company::query()
            ->where('client_id', $client->id)
            ->pluck('id');
    }

    protected function workspaceCompanyIds(Client $client, ?Collection $accountCompanyIds = null): Collection
    {
        $companyIds = $accountCompanyIds ?: $this->accountCompanyIds($client);

        if ($this->selectedCompanyId && $companyIds->contains($this->selectedCompanyId)) {
            return collect([$this->selectedCompanyId]);
        }

        return $companyIds;
    }

    protected function selectedCompany(Client $client): ?Company
    {
        if (! $this->selectedCompanyId) {
            return null;
        }

        return Company::query()
            ->where('client_id', $client->id)
            ->with(['plan', 'mailSetting.activeSmtpCredential', 'brandFromEmails'])
            ->withCount(['emailContacts', 'emailLists', 'emailTemplates', 'emailCampaigns'])
            ->find($this->selectedCompanyId);
    }

    protected function loadSelectedCompanySmtpForm(): void
    {
        $client = Client::query()->find($this->clientId);

        if (! $client) {
            return;
        }

        $brand = $this->selectedCompany($client);

        if (! $brand) {
            return;
        }

        $credential = $this->brandSmtpCredential($brand);
        $fromOptions = $this->brandSmtpFromEmailOptions($brand);
        $defaultFrom = $brand->mailSetting?->from_address
            ?: $credential?->from_address
            ?: ($fromOptions->first() ?: ($brand->company_email ?: $brand->email ?: ''));

        $mailSettingProvider = (string) ($brand->mailSetting?->config['provider'] ?? '');
        $this->smtpProvider = array_key_exists($mailSettingProvider, $this->smtpProviderPresets()) ? $mailSettingProvider : 'zeptomail';
        $preset = $this->smtpProviderPresets()[$this->smtpProvider];

        $this->smtpCredentialId = $credential?->id;
        $this->smtpHost = (string) ($credential?->host ?: $preset['host']);
        $this->smtpPort = (string) ($credential?->port ?: 587);
        $this->smtpUsername = (string) ($credential?->username ?: $preset['username']);
        $this->smtpPassword = (string) ($credential?->password ?: '');
        $this->smtpEncryption = (string) ($credential?->encryption ?: 'tls');
        $this->smtpFromAddress = (string) $defaultFrom;
        $this->smtpFromName = (string) ($brand->mailSetting?->from_name ?: $credential?->from_name ?: ($brand->company_name ?: $brand->name ?: ''));
        $this->smtpTestEmail = (string) ($this->smtpTestEmail ?: $client->email);
    }

    protected function smtpProviderPresets(): array
    {
        return [
            'zeptomail' => [
                'label' => 'ZeptoMail',
                'host' => 'smtp.zeptomail.in',
                'port' => '587',
                'username' => 'emailapikey',
                'encryption' => 'tls',
                'webhook' => 'Use ZeptoMail Agent Webhooks and enable Hard bounced and Soft bounced events.',
                'events' => ['Hard bounced', 'Soft bounced'],
                'bounce_method' => 'webhook',
            ],
            'amazon_ses' => [
                'label' => 'Amazon SES',
                'host' => 'email-smtp.ap-south-1.amazonaws.com',
                'port' => '587',
                'username' => 'SES SMTP username',
                'encryption' => 'tls',
                'webhook' => 'Use Amazon SNS notifications for Bounce events. Subscribe SNS to the webhook URL below.',
                'events' => ['Permanent Bounce', 'Transient Bounce'],
                'bounce_method' => 'webhook',
            ],
            'sendgrid' => [
                'label' => 'SendGrid',
                'host' => 'smtp.sendgrid.net',
                'port' => '587',
                'username' => 'apikey',
                'encryption' => 'tls',
                'webhook' => 'Use SendGrid Event Webhook and enable bounce and dropped events.',
                'events' => ['bounce', 'dropped'],
                'bounce_method' => 'webhook',
            ],
            'mailgun' => [
                'label' => 'Mailgun',
                'host' => 'smtp.mailgun.org',
                'port' => '587',
                'username' => 'postmaster@your-domain',
                'encryption' => 'tls',
                'webhook' => 'Use Mailgun Webhooks and enable Permanent Fail and Temporary Fail events.',
                'events' => ['permanent_fail', 'temporary_fail'],
                'bounce_method' => 'webhook',
            ],
            'gmail' => [
                'label' => 'Gmail',
                'host' => 'smtp.gmail.com',
                'port' => '587',
                'username' => 'your Gmail address',
                'encryption' => 'tls',
                'webhook' => 'Gmail does not provide bounce webhooks. Use the scheduled mailbox bounce checker with an app password/IMAP mailbox.',
                'events' => ['Mailbox bounce scan'],
                'bounce_method' => 'mailbox',
            ],
            'custom' => [
                'label' => 'Custom SMTP',
                'host' => '',
                'port' => '587',
                'username' => '',
                'encryption' => 'tls',
                'webhook' => 'Use a provider webhook if available, or mailbox bounce scanning for returned mail.',
                'events' => ['Bounce webhook or mailbox scan'],
                'bounce_method' => 'webhook',
            ],
        ];
    }

    protected function smtpProviderLabel(string $provider): string
    {
        return $this->smtpProviderPresets()[$provider]['label'] ?? 'Custom SMTP';
    }

    protected function smtpProviderBounceMethodLabel(string $provider): string
    {
        $preset = $this->smtpProviderPresets()[$provider] ?? $this->smtpProviderPresets()['custom'];

        return ($preset['bounce_method'] ?? 'webhook') === 'mailbox'
            ? 'automatic mailbox scanning'
            : 'provider webhook tracking';
    }

    protected function smtpProviderWebhookType(string $provider): string
    {
        return in_array($provider, ['gmail', 'custom'], true) ? 'generic' : $provider;
    }

    protected function brandSmtpCredential(Company $brand): ?AdminSmtpCredential
    {
        return AdminSmtpCredential::query()
            ->where('client_id', $brand->id)
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->first();
    }

    protected function brandSmtpFromEmailOptions(Company $brand): Collection
    {
        $emails = collect($brand->brandFromEmails)
            ->pluck('from_address')
            ->filter()
            ->map(fn (string $email): string => strtolower(trim($email)));

        foreach ([$brand->mailSetting?->from_address, $brand->company_email, $brand->email] as $email) {
            if (filled($email)) {
                $emails->push(strtolower(trim((string) $email)));
            }
        }

        return $emails->unique()->values();
    }

    protected function isMaskedSmtpPassword(string $password): bool
    {
        $normalized = strtolower(trim($password));

        return in_array($normalized, ['********', '*******', '******', '*****', 'password', 'app password'], true)
            || (strlen($normalized) >= 4 && preg_match('/^[*x]+$/i', $normalized) === 1);
    }

    protected function domainFromEmail(string $email): ?string
    {
        $email = strtolower(trim($email));

        if (! str_contains($email, '@')) {
            return null;
        }

        return explode('@', $email, 2)[1] ?: null;
    }

    protected function requiresCompanySelection(Client $client): bool
    {
        return (int) ($client->account_companies_count ?? $this->accountCompanyIds($client)->count()) > 1
            && $this->selectedCompanyId === null;
    }

    protected function mustSelectCompanyFirst(?Collection $companyIds = null): bool
    {
        return $this->selectedCompanyId === null
            && ($companyIds ? $companyIds->count() : Company::query()->where('client_id', $this->clientId)->count()) > 1;
    }

    protected function resetWorkspaceBrandForm(): void
    {
        $this->workspaceBrandModalMode = 'create';
        $this->editingWorkspaceBrandId = null;
        $this->workspaceBrandName = '';
        $this->workspaceBrandDomain = '';
        $this->workspaceBrandFromEmailNames = ['support'];
    }

    protected function workspaceBrandRules(): array
    {
        return [
            'workspaceBrandName' => ['required', 'string', 'max:190'],
            'workspaceBrandDomain' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/'],
            'workspaceBrandFromEmailNames' => ['required', 'array', 'min:1'],
            'workspaceBrandFromEmailNames.*' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9._%+\-]+(@[A-Za-z0-9.-]+\.[A-Za-z]{2,})?$/'],
        ];
    }

    protected function syncWorkspaceBrandFromEmails(Company $brand, string $domain, array $localParts): void
    {
        $existingEmails = BrandFromEmail::query()
            ->where('brand_id', $brand->id)
            ->get()
            ->keyBy(fn (BrandFromEmail $fromEmail): string => strtolower(trim((string) $fromEmail->from_address)));

        $addresses = collect($localParts)
            ->map(fn (string $localPart): string => $this->composeFromAddress($localPart, $domain))
            ->values()
            ->all();

        $existingEmails->each(function (BrandFromEmail $fromEmail) use ($addresses): void {
            if (! in_array(strtolower(trim((string) $fromEmail->from_address)), $addresses, true)) {
                $fromEmail->delete();
            }
        });

        foreach ($localParts as $localPart) {
            $address = $this->composeFromAddress($localPart, $domain);
            $existing = $existingEmails->get($address);

            if ($existing) {
                $existing->update(['local_part' => $localPart]);
            } else {
                BrandFromEmail::query()->create([
                    'brand_id' => $brand->id,
                    'local_part' => $localPart,
                    'from_address' => $address,
                    'is_approved' => true,
                    'email_verified_at' => now(),
                ]);
            }
        }
    }

    protected function normalizedFromEmailNames(array $items): array
    {
        return collect($items)
            ->map(function ($value): string {
                $value = strtolower(trim((string) $value));

                return str_contains($value, '@') ? explode('@', $value, 2)[0] : $value;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function normalizedDomain(string $domain): string
    {
        return strtolower(ltrim(trim($domain), '@'));
    }

    protected function localPartFromEmail(string $email): ?string
    {
        $email = strtolower(trim($email));

        if (! str_contains($email, '@')) {
            return $email ?: null;
        }

        return explode('@', $email, 2)[0] ?: null;
    }

    protected function composeFromAddress(string $localPart, string $domain): string
    {
        return strtolower(trim($localPart).'@'.$this->normalizedDomain($domain));
    }

}
