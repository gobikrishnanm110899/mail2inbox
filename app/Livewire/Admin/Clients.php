<?php

namespace App\Livewire\Admin;

use App\Models\Client;
use App\Models\Company;
use App\Models\AdminSmtpCredential;
use App\Models\BrandFromEmail;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Models\MailSetting;
use App\Models\Plan;
use App\Services\InvoiceWorkflowService;
use App\Traits\HasPagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Clients | Eamil')]
class Clients extends Component
{
    use HasPagination;

    public string $search       = '';
    public string $statusFilter = '';
    public string $planFilter   = '';
    public bool $showClientPreview = false;
    public array $clientPreview = [];
    public bool $showCreditModal = false;
    public ?int $creditClientId = null;
    public string $creditOption = 'paid_5000';
    public bool $creditIncludeGst = true;
    public bool $showBrandModal = false;
    public string $brandModalMode = 'client';
    public ?int $brandModalClientId = null;
    public ?int $editingClientId = null;
    public string $clientName = '';
    public string $clientOrganization = '';
    public string $clientEmail = '';
    public string $clientPhone = '';
    public string $clientAddress = '';
    public string $clientGstNumber = '';
    public string $brandName = '';
    public string $brandDomain = '';
    public array $brandFromEmailNames = ['support'];

    protected const CREDIT_RATE = 0.10;
    protected const GST_RATE = 18.0;
    protected const CREDIT_OPTIONS = [
        'free_5000' => ['credits' => 5000, 'free' => true, 'label' => 'Free 5,000 credits'],
        'paid_5000' => ['credits' => 5000, 'free' => false, 'label' => '5,000 credits'],
        'paid_10000' => ['credits' => 10000, 'free' => false, 'label' => '10,000 credits'],
        'paid_15000' => ['credits' => 15000, 'free' => false, 'label' => '15,000 credits'],
        'paid_20000' => ['credits' => 20000, 'free' => false, 'label' => '20,000 credits'],
        'paid_30000' => ['credits' => 30000, 'free' => false, 'label' => '30,000 credits'],
        'paid_40000' => ['credits' => 40000, 'free' => false, 'label' => '40,000 credits'],
        'paid_50000' => ['credits' => 50000, 'free' => false, 'label' => '50,000 credits'],
        'paid_75000' => ['credits' => 75000, 'free' => false, 'label' => '75,000 credits'],
        'paid_100000' => ['credits' => 100000, 'free' => false, 'label' => '100,000 credits'],
    ];

    /* ──────────────── Filters ──────────────── */

    public function updatingSearch(): void       { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }
    public function updatingPlanFilter(): void   { $this->resetPage(); }

    /* ──────────────── Status / credits ──────────────── */

    public function toggleStatus(int $clientId): void
    {
        $client = Client::query()->findOrFail($clientId);
        $client->update(['status' => $client->status === 'active' ? 'suspended' : 'active']);
        session()->flash('success', 'Client access is now '.str($client->fresh()->status)->headline().'.');
    }

    public function previewClient(int $clientId): void
    {
        $client = Client::query()
            ->with('plan')
            ->findOrFail($clientId);

        $brandCount = Company::query()
            ->where('client_id', $client->id)
            ->count();

        $this->clientPreview = [
            'name' => $client->name,
            'organization' => $client->organization,
            'email' => $client->email,
            'phone' => $client->phone,
            'gst_number' => $client->gst_number,
            'address' => $client->address,
            'status' => str($client->status ?: 'active')->headline()->toString(),
            'plan' => $client->plan?->name ?? 'No plan',
            'credits' => number_format((int) $client->credits),
            'brand_count' => number_format($brandCount),
        ];

        $this->showClientPreview = true;
    }

    public function closeClientPreview(): void
    {
        $this->showClientPreview = false;
        $this->clientPreview = [];
    }

    public function openCreateClientModal(): void
    {
        $this->resetBrandForm();
        $this->brandModalMode = 'client';
        $this->brandModalClientId = null;
        $this->editingClientId = null;
        $this->showBrandModal = true;
    }

    public function openEditClientModal(int $clientId): void
    {
        $client = Client::query()->findOrFail($clientId);

        $this->resetBrandForm();
        $this->brandModalMode = 'edit-client';
        $this->brandModalClientId = null;
        $this->editingClientId = $client->id;
        $this->clientName = (string) $client->name;
        $this->clientOrganization = (string) ($client->organization ?? '');
        $this->clientEmail = (string) $client->email;
        $this->clientPhone = (string) ($client->phone ?? '');
        $this->clientAddress = (string) ($client->address ?? '');
        $this->clientGstNumber = (string) ($client->gst_number ?? '');
        $this->showBrandModal = true;
    }

    public function openAddBrandModal(int $clientId): void
    {
        $client = Client::query()->findOrFail($clientId);

        $this->resetBrandForm();
        $this->brandModalMode = 'brand';
        $this->brandModalClientId = $client->id;
        $this->showBrandModal = true;
    }

    public function closeBrandModal(): void
    {
        $this->showBrandModal = false;
        $this->brandModalMode = 'client';
        $this->brandModalClientId = null;
        $this->editingClientId = null;
        $this->resetBrandForm();
        $this->resetValidation();
    }

    public function addBrandFromEmail(): void
    {
        $this->brandFromEmailNames[] = '';
    }

    public function removeBrandFromEmail(int $index): void
    {
        if (count($this->brandFromEmailNames) <= 1) {
            $this->brandFromEmailNames = ['support'];

            return;
        }

        unset($this->brandFromEmailNames[$index]);
        $this->brandFromEmailNames = array_values($this->brandFromEmailNames);
    }

    public function saveClient(): void
    {
        $validated = $this->validate($this->clientRules());
        $plan = Plan::query()->orderBy('price')->first();

        Client::query()->create([
            'name' => $validated['clientName'],
            'organization' => $validated['clientOrganization'],
            'email' => $validated['clientEmail'],
            'phone' => $validated['clientPhone'],
            'address' => $validated['clientAddress'],
            'gst_number' => $validated['clientGstNumber'] ?: null,
            'password' => null,
            'credits' => 0,
            'plan_id' => $plan?->id,
            'timezone' => config('app.timezone'),
            'status' => 'active',
        ]);

        session()->flash('success', 'Client created.');
        $this->closeBrandModal();
        $this->resetPage();
    }

    public function updateClient(): void
    {
        $client = Client::query()->findOrFail((int) $this->editingClientId);
        $validated = $this->validate($this->editClientRules($client->id));

        $payload = [
            'name' => $validated['clientName'],
            'organization' => $validated['clientOrganization'],
            'email' => $validated['clientEmail'],
            'phone' => $validated['clientPhone'],
            'address' => $validated['clientAddress'],
            'gst_number' => $validated['clientGstNumber'] ?: null,
        ];

        $client->update($payload);

        session()->flash('success', 'Client updated.');
        $this->closeBrandModal();
    }

    public function saveBrandForClient(): void
    {
        $validated = $this->validate($this->brandOnlyRules());
        $client = Client::query()->findOrFail((int) $this->brandModalClientId);

        DB::transaction(fn () => $this->createBrandForClient($client, $validated));

        session()->flash('success', 'Brand added to '.$client->name.'.');
        $this->closeBrandModal();
    }

    public function openCreditModal(int $clientId): void
    {
        $client = Client::query()->findOrFail($clientId);

        $this->creditClientId = $client->id;
        $this->creditOption = 'paid_5000';
        $this->creditIncludeGst = true;
        $this->showCreditModal = true;
    }

    public function closeCreditModal(): void
    {
        $this->showCreditModal = false;
        $this->creditClientId = null;
        $this->creditOption = 'paid_5000';
        $this->creditIncludeGst = true;
        $this->resetValidation();
    }

    public function grantCredits(InvoiceWorkflowService $workflow): void
    {
        $validated = $this->validate([
            'creditClientId' => ['required', 'integer', 'exists:clients,id'],
            'creditOption' => ['required', 'string', 'in:'.implode(',', array_keys(self::CREDIT_OPTIONS))],
            'creditIncludeGst' => ['boolean'],
        ]);

        $client = Client::query()->findOrFail((int) $validated['creditClientId']);
        $invoiceWorkspace = $client->companyProfiles()->orderBy('id')->first();

        if (! $invoiceWorkspace) {
            session()->flash('error', 'Create a workspace for this client before adding credits.');
            $this->closeCreditModal();

            return;
        }

        $selectedCreditOption = self::CREDIT_OPTIONS[$validated['creditOption']];
        $credits = (int) $selectedCreditOption['credits'];
        $isFree = (bool) $selectedCreditOption['free'];
        $subtotal = $isFree ? 0.0 : round($credits * self::CREDIT_RATE, 2);
        $taxRate = (! $isFree && $validated['creditIncludeGst']) ? self::GST_RATE : 0.0;
        $invoiceNotes = $isFree ? 'Admin free credit grant.' : 'Admin credit grant.';
        $paymentNotes = $isFree ? 'Free credits added manually by admin.' : 'Credits added manually by admin.';

        DB::transaction(function () use ($client, $invoiceWorkspace, $credits, $subtotal, $taxRate, $invoiceNotes, $paymentNotes, $workflow): void {
            $invoice = $workflow->createInvoice($invoiceWorkspace, [
                'customer_name' => $client->organization ?: $client->name,
                'customer_email' => $client->email,
                'tax_rate' => $taxRate,
                'items' => [[
                    'name' => number_format($credits).' email credits',
                    'quantity' => 1,
                    'price' => $subtotal,
                ]],
                'notes' => $invoiceNotes,
            ]);

            $workflow->payInvoice($invoice, 'admin_manual_credit', $paymentNotes);

            $client->increment('credits', $credits);
        });

        session()->flash('success', 'Added '.number_format($credits).' credits to '.$client->name.'.');
        $this->closeCreditModal();
    }

    /* ──────────────── Render ──────────────── */

    public function render()
    {
        $globalSmtp = AdminSmtpCredential::globalCredential();

        $clients = Client::query()
            ->with(['plan'])
            ->withCount([
                'companyProfiles',
            ])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($nested) {
                    $nested->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhereHas('companyProfiles', function ($companyQuery) {
                            $companyQuery->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('email', 'like', '%'.$this->search.'%');
                        });
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->planFilter !== '', fn ($q) => $q->where('plan_id', $this->planFilter))
            ->latest()
            ->paginate(15);

        $clients->getCollection()->transform(function (Client $client): Client {
            $companyIds = Company::query()
                ->where('client_id', $client->id)
                ->pluck('id');

            $client->setAttribute('first_account_company_id', $companyIds->first());
            $client->setAttribute('account_companies_count', $companyIds->count());
            $client->setAttribute('email_contacts_count', \App\Models\EmailContact::query()->whereIn('company_id', $companyIds)->count());
            $client->setAttribute('email_lists_count', \App\Models\EmailList::query()->whereIn('company_id', $companyIds)->count());
            $client->setAttribute('email_templates_count', \App\Models\EmailTemplate::query()->whereIn('client_id', $companyIds)->count());
            $client->setAttribute('email_campaigns_count', EmailCampaign::query()->whereIn('client_id', $companyIds)->count());
            $delivery = EmailLog::query()
                ->whereHas('campaign', fn ($query) => $query->whereIn('client_id', $companyIds))
                ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent_total', [EmailLog::STATUS_SENT])
                ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as bounced_total', [EmailLog::STATUS_BOUNCED])
                ->first();

            $client->setAttribute('sent_recipients_count', (int) ($delivery?->sent_total ?? 0));
            $client->setAttribute('bounced_recipients_count', (int) ($delivery?->bounced_total ?? 0));
            $client->setAttribute('active_campaigns_count', EmailCampaign::query()
                ->whereIn('client_id', $companyIds)
                ->whereIn('status', [
                    EmailCampaign::STATUS_QUEUED,
                    EmailCampaign::STATUS_PROCESSING,
                    EmailCampaign::STATUS_PAUSED,
                ])
                ->count());
            $client->setAttribute('pending_invoices_count', Invoice::query()
                ->whereIn('client_id', $companyIds)
                ->where('status', 'pending')
                ->count());

            return $client;
        });

        return view('livewire.admin.clients', [
            'clients' => $clients,
            'globalSmtp' => $globalSmtp,
            'plans'   => Plan::query()->orderBy('price')->get(),
            'creditModalClient' => $this->creditClientId ? Client::query()->find($this->creditClientId) : null,
            'brandModalClient' => $this->brandModalClientId ? Client::query()->find($this->brandModalClientId) : null,
            'editingClient' => $this->editingClientId ? Client::query()->find($this->editingClientId) : null,
            'creditOptions' => self::CREDIT_OPTIONS,
            'creditSummary' => $this->creditSummary(),
        ]);
    }

    protected function creditSummary(): array
    {
        $selectedCreditOption = self::CREDIT_OPTIONS[$this->creditOption] ?? self::CREDIT_OPTIONS['paid_5000'];
        $credits = (int) $selectedCreditOption['credits'];
        $isFree = (bool) $selectedCreditOption['free'];
        $subtotal = $isFree ? 0.0 : round($credits * self::CREDIT_RATE, 2);
        $gst = (! $isFree && $this->creditIncludeGst) ? round($subtotal * (self::GST_RATE / 100), 2) : 0.0;

        return [
            'credits' => $credits,
            'free' => $isFree,
            'subtotal' => $subtotal,
            'gst' => $gst,
            'total' => round($subtotal + $gst, 2),
        ];
    }

    protected function resetBrandForm(): void
    {
        $this->clientName = '';
        $this->clientOrganization = '';
        $this->clientEmail = '';
        $this->clientPhone = '';
        $this->clientAddress = '';
        $this->clientGstNumber = '';
        $this->brandName = '';
        $this->brandDomain = '';
        $this->brandFromEmailNames = ['support'];
    }

    protected function clientRules(): array
    {
        return [
            'clientName' => ['required', 'string', 'max:120'],
            'clientOrganization' => ['required', 'string', 'max:190'],
            'clientEmail' => ['required', 'email', 'max:190', Rule::unique('clients', 'email')],
            'clientPhone' => ['required', 'string', 'max:40'],
            'clientAddress' => ['required', 'string', 'max:500'],
            'clientGstNumber' => ['nullable', 'string', 'max:40'],
        ];
    }

    protected function editClientRules(int $clientId): array
    {
        return [
            'editingClientId' => ['required', 'integer', 'exists:clients,id'],
            'clientName' => ['required', 'string', 'max:120'],
            'clientOrganization' => ['required', 'string', 'max:190'],
            'clientEmail' => ['required', 'email', 'max:190', Rule::unique('clients', 'email')->ignore($clientId)],
            'clientPhone' => ['required', 'string', 'max:40'],
            'clientAddress' => ['required', 'string', 'max:500'],
            'clientGstNumber' => ['nullable', 'string', 'max:40'],
        ];
    }

    protected function brandOnlyRules(): array
    {
        return array_merge([
            'brandModalClientId' => ['required', 'integer', 'exists:clients,id'],
        ], $this->brandRules());
    }

    protected function brandRules(): array
    {
        return [
            'brandName' => ['required', 'string', 'max:190'],
            'brandDomain' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/'],
            'brandFromEmailNames' => ['required', 'array', 'min:1'],
            'brandFromEmailNames.*' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9._%+\-]+$/'],
        ];
    }

    protected function createBrandForClient(Client $client, array $validated): Company
    {
        $localParts = $this->normalizedFromEmailNames($validated['brandFromEmailNames']);
        $primaryFromAddress = $this->composeFromAddress($localParts[0], $validated['brandDomain']);

        if (Company::query()->where('client_id', $client->id)->where('email', $primaryFromAddress)->exists()) {
            throw ValidationException::withMessages([
                'brandFromEmailNames.0' => 'This primary sender email already exists for this client.',
            ]);
        }

        $brand = Company::query()->create([
            'client_id' => $client->id,
            'credits' => (int) ($client->credits ?? 0),
            'plan_id' => $client->plan_id,
            'name' => $validated['brandName'],
            'email' => $primaryFromAddress,
            'contact_person' => $client->name,
            'phone' => $client->phone,
            'address' => $client->address,
            'timezone' => $client->timezone ?: config('app.timezone'),
            'status' => 'active',
            'is_approved' => true,
        ]);

        foreach ($localParts as $localPart) {
            BrandFromEmail::query()->create([
                'brand_id' => $brand->id,
                'local_part' => $localPart,
                'from_address' => $this->composeFromAddress($localPart, $validated['brandDomain']),
                'is_approved' => true,
            ]);
        }

        MailSetting::query()->updateOrCreate(
            ['client_id' => $brand->id],
            [
                'driver' => 'smtp',
                'from_address' => $primaryFromAddress,
                'domain_name' => Str::lower(trim($validated['brandDomain'])),
            ]
        );

        return $brand;
    }

    protected function normalizedFromEmailNames(array $items): array
    {
        return collect($items)
            ->map(fn ($value) => Str::lower(trim((string) $value)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function composeFromAddress(string $localPart, string $domain): string
    {
        return Str::lower(trim($localPart).'@'.trim($domain));
    }
}
