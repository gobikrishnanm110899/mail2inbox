<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\InteractsWithSmtpConfiguration;
use App\Mail\EmailVerificationMail;
use App\Models\AdminSmtpCredential;
use App\Models\Brand;
use App\Models\BrandFromEmail;
use App\Models\Client;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\EmailTemplate;
use App\Models\Import;
use App\Models\Invoice;
use App\Models\MailSetting;
use App\Models\UnsubscribeLog;
use App\Services\EmailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Brands | Eamil')]
class BrandManager extends Component
{
    use InteractsWithSmtpConfiguration;

    public string $mode = 'index';
    public ?int $selectedBrandId = null;

    public string $brand_name = '';
    public string $domain_name = '';
    public array $from_email_names = [''];
    public bool $showTestEmailModal = false;
    public string $testEmailRecipient = '';
    public ?int $testFromEmailId = null;
    public string $testFromAddress = '';
    public bool $testEmailSent = false;

    public function mount(string $mode = 'index', int|string|null $brand = null): void
    {
        $this->mode = in_array($mode, ['index', 'create', 'show', 'edit'], true) ? $mode : 'index';
        $this->selectedBrandId = is_numeric($brand) ? (int) $brand : null;

        if ($this->mode !== 'create' && ! $this->ownedBrandsQuery()->exists()) {
            session()->flash('error', 'Create your first brand to continue.');
            $this->redirectRoute('client.brands.create', navigate: true);

            return;
        }

        if ($this->mode === 'edit' && $this->selectedBrandId !== null) {
            $this->fillBrandForm($this->ownedBrandsQuery()->with(['brandFromEmails', 'mailSetting'])->findOrFail($this->selectedBrandId));
        }
    }

    public function addFromEmail(): void
    {
        $this->from_email_names[] = '';
    }

    public function updatedDomainName(string $value): void
    {
        $normalized = $this->normalizedDomain($value);

        if ($this->domain_name !== $normalized) {
            $this->domain_name = $normalized;
        }
    }

    public function removeFromEmail(int $index): void
    {
        if (count($this->from_email_names) <= 1) {
            $this->from_email_names = [''];

            return;
        }

        unset($this->from_email_names[$index]);
        $this->from_email_names = array_values($this->from_email_names);
    }

    public function createBrand(): void
    {
        $validated = $this->validate($this->rules());
        $account = $this->accountProfile();
        $domain = $this->normalizedDomain($validated['domain_name']);
        $localParts = $this->normalizedFromEmailNames($validated['from_email_names']);
        $primaryFromAddress = $this->composeFromAddress($localParts[0], $domain);

        $brand = Brand::query()->create([
            'client_id' => $this->accountId(),
            'credits' => $account->credits,
            'plan_id' => $account->plan_id,
            'name' => $validated['brand_name'],
            'email' => $primaryFromAddress,
            'contact_person' => null,
            'phone' => null,
            'website' => null,
            'address' => null,
            'pincode' => null,
            'notes' => null,
            'timezone' => $account->timezone ?: config('app.timezone'),
            'status' => 'active',
            'is_approved' => false,
        ]);

        $this->syncFromEmails($brand, $domain, $localParts);

        MailSetting::updateOrCreate(
            ['client_id' => $brand->id],
            [
                'driver' => 'smtp',
                'from_address' => $primaryFromAddress,
                'domain_name' => $domain,
            ]
        );

        // Send verification emails to all newly created from-emails
        $this->sendVerificationEmails($brand);

        session()->put('active_company_id', $brand->id);
        session()->flash('success', 'Brand created. Verification emails have been sent to all sender addresses.');

        $this->redirectRoute('client.brands.show', ['brand' => $brand->id], navigate: true);
    }

    public function updateBrand(): mixed
    {
        if ($this->selectedBrandId === null) {
            abort(404);
        }

        $brand = $this->ownedBrandsQuery()->findOrFail($this->selectedBrandId);
        $validated = $this->validate($this->rules());
        $domain = $this->normalizedDomain($validated['domain_name']);
        $localParts = $this->normalizedFromEmailNames($validated['from_email_names']);
        $primaryFromAddress = $this->composeFromAddress($localParts[0], $domain);

        $brand->update([
            'name' => $validated['brand_name'],
            'email' => $primaryFromAddress,
            'is_approved' => false,
        ]);

        $this->syncFromEmails($brand, $domain, $localParts);

        MailSetting::updateOrCreate(
            ['client_id' => $brand->id],
            [
                'driver' => 'smtp',
                'from_address' => $primaryFromAddress,
                'domain_name' => $domain,
            ]
        );

        // Send verification emails only to new (unverified) from-emails
        $this->sendVerificationEmails($brand, onlyUnverified: true);

        session()->flash('success', 'Brand updated. Verification emails have been sent to new sender addresses.');

        return $this->redirectRoute('client.brands.show', ['brand' => $brand->id], navigate: true);
    }

    /**
     * Resend verification email for a specific from-email.
     */
    public function resendVerification(int $fromEmailId): void
    {
        $fromEmail = BrandFromEmail::query()
            ->whereHas('brand', fn ($q) => $q->where('client_id', $this->accountId()))
            ->findOrFail($fromEmailId);

        if ($fromEmail->is_verified) {
            session()->flash('success', 'This email is already verified.');

            return;
        }

        $fromEmail->generateVerificationToken();

        try {
            Mail::to($fromEmail->from_address)->send(new EmailVerificationMail($fromEmail));
            session()->flash('success', 'Verification email resent to ' . $fromEmail->from_address . '.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Failed to send verification email. Please try again later.');
        }
    }

    public function openTestEmailModal(int $fromEmailId): void
    {
        $brand = $this->selectedBrandForAction();
        $account = $this->accountProfile();
        $fromEmail = BrandFromEmail::query()
            ->where('brand_id', $brand->id)
            ->findOrFail($fromEmailId);

        $this->testFromEmailId = $fromEmail->id;
        $this->testFromAddress = strtolower(trim((string) $fromEmail->from_address));
        $this->testEmailRecipient = $this->testFromAddress ?: (string) $account->email;
        $this->testEmailSent = false;
        $this->showTestEmailModal = true;
    }

    public function closeTestEmailModal(): void
    {
        $this->showTestEmailModal = false;
        $this->testEmailSent = false;
    }

    public function sendBrandTestEmail(): void
    {
        $brand = $this->selectedBrandForAction();
        $brand->loadMissing('mailSetting.activeSmtpCredential');

        $validated = $this->validate([
            'testEmailRecipient' => ['required', 'email', 'max:190'],
            'testFromAddress' => ['required', 'email', 'max:190'],
        ]);

        $fromAddress = strtolower(trim((string) $validated['testFromAddress']));

        if (! $brand->mailSetting?->activeSmtpCredential) {
            session()->flash('error', 'Brand SMTP is not configured yet.');
            return;
        }

        if (blank($fromAddress)) {
            session()->flash('error', 'No approved sender email is available for this brand.');
            return;
        }

        $smtpDomain = $brand->mailSetting?->domain_name ?: $this->domainFromEmail((string) $brand->mailSetting?->activeSmtpCredential?->from_address);
        $fromDomain = $this->domainFromEmail($fromAddress);

        if ($smtpDomain && $fromDomain && strtolower($smtpDomain) !== strtolower($fromDomain)) {
            session()->flash('error', 'Sender email domain must match the brand SMTP domain.');
            return;
        }

        $response = app(EmailService::class)->sendTestEmail(
            $brand,
            strtolower(trim((string) $validated['testEmailRecipient'])),
            $fromAddress,
        );

        $this->testEmailSent = $response['ok'];
        $this->showTestEmailModal = false;

        session()->flash(
            $response['ok'] ? 'success' : 'error',
            $response['ok']
                ? 'Test email sent to '.$validated['testEmailRecipient'].'.'
                : 'Test email failed for '.$validated['testEmailRecipient'].': '.($response['data']['response'] ?? $response['message'])
        );
    }

    public function switchBrand(int $brandId)
    {
        $brand = $this->ownedBrandsQuery()->findOrFail($brandId);

        session()->put('active_company_id', $brand->id);
        session()->flash('success', 'Workspace switched to '.$brand->company_name.'.');

        return $this->redirectRoute('client.dashboard', navigate: true);
    }

    public function deleteBrand(int $brandId): void
    {
        $activeBrandId = $this->activeBrandId();
        $brand = $this->ownedBrandsQuery()->findOrFail($brandId);

        if ($brand->id === $activeBrandId) {
            session()->flash('error', 'Switch to another brand before deleting this workspace.');

            return;
        }

        DB::transaction(function () use ($brand): void {
            $brandId = (int) $brand->id;

            EmailCampaign::query()->where('client_id', $brandId)->get()->each(function (EmailCampaign $campaign): void {
                $campaign->recipients()->delete();
                $campaign->delete();
            });

            EmailList::query()->where('company_id', $brandId)->get()->each(function (EmailList $list): void {
                $list->contacts()->detach();
                $list->delete();
            });

            EmailContact::query()->where('company_id', $brandId)->get()->each(function (EmailContact $contact): void {
                $contact->emailLists()->detach();
                $contact->delete();
            });

            Import::query()->where('company_id', $brandId)->get()->each(function (Import $import): void {
                $import->rows()->delete();
                $import->delete();
            });

            BrandFromEmail::query()->where('brand_id', $brandId)->delete();
            UnsubscribeLog::query()->where('company_id', $brandId)->delete();
            Invoice::query()->where('client_id', $brandId)->delete();
            MailSetting::query()->where('client_id', $brandId)->delete();
            AdminSmtpCredential::query()->where('client_id', $brandId)->delete();
            EmailTemplate::query()->where('client_id', $brandId)->delete();

            $brand->delete();
        });

        session()->flash('success', 'Brand deleted.');
        $this->redirectRoute('client.brands', navigate: true);
    }

    public function render()
    {
        $activeBrandId = (int) (session('active_company_id') ?: 0);

        $brands = $this->ownedBrandsQuery()
            ->with(['mailSetting.activeSmtpCredential', 'brandFromEmails'])
            ->withCount(['emailContacts', 'emailLists', 'emailTemplates', 'emailCampaigns'])
            ->orderByDesc('updated_at')
            ->get();

        $selectedBrand = $this->selectedBrandId
            ? $brands->firstWhere('id', $this->selectedBrandId)
            : ($this->mode === 'show' ? $brands->firstWhere('id', $activeBrandId) : null);

        if ($this->mode === 'show' && ! $selectedBrand) {
            abort(404);
        }

        $smtpConfiguration = $selectedBrand
            ? $this->smtpConfigurationState($selectedBrand)
            : [
                'ready' => false,
                'hasPreferences' => false,
                'hasCredential' => false,
                'usesSmtpDriver' => true,
                'message' => 'Create your first brand first. SMTP can be configured after the brand is saved.',
                'settingsUrl' => route('client.brands'),
            ];

        return view('livewire.client.brand-manager', [
            'brands' => $brands,
            'selectedBrand' => $selectedBrand,
            'activeBrandId' => $activeBrandId,
            'smtpConfiguration' => $smtpConfiguration,
        ]);
    }

    protected function selectedBrandForAction(): Brand
    {
        abort_unless($this->selectedBrandId !== null, 404);

        return $this->ownedBrandsQuery()
            ->with(['mailSetting.activeSmtpCredential', 'brandFromEmails'])
            ->findOrFail($this->selectedBrandId);
    }

    protected function brandTestFromAddress(Brand $brand): string
    {
        return (string) (
            $brand->mailSetting?->from_address
            ?: $brand->approvedBrandFromEmails()->orderBy('from_address')->value('from_address')
            ?: $brand->email
            ?: ''
        );
    }

    protected function rules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:190'],
            'domain_name' => ['required', 'string', 'max:190'],
            'from_email_names' => ['required', 'array', 'min:1'],
            'from_email_names.*' => ['required', 'string', 'max:120'],
        ];
    }

    protected function fillBrandForm(Brand $brand): void
    {
        $brand->loadMissing(['brandFromEmails', 'mailSetting']);

        $this->brand_name = (string) $brand->company_name;
        $this->domain_name = (string) ($brand->mailSetting?->domain_name ?: $this->splitFromAddress((string) $brand->email)[1]);
        $this->from_email_names = $brand->brandFromEmails
            ->pluck('local_part')
            ->filter(fn ($value) => filled($value))
            ->values()
            ->all();

        if ($this->from_email_names === []) {
            $this->from_email_names = [$this->splitFromAddress((string) $brand->email)[0]];
        }
    }

    protected function ownedBrandsQuery()
    {
        return Brand::query()->where('client_id', $this->accountId());
    }

    protected function accountProfile(): Client
    {
        return Client::query()->findOrFail($this->accountId());
    }

    protected function accountId(): int
    {
        return (int) auth('client')->id();
    }

    protected function activeBrandId(): int
    {
        return (int) (session('active_company_id') ?: 0);
    }

    protected function normalizedFromEmailNames(array $items): array
    {
        return collect($items)
            ->map(function ($value): string {
                $value = Str::lower(trim((string) $value));

                return str_contains($value, '@') ? explode('@', $value, 2)[0] : $value;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function normalizedDomain(string $domain): string
    {
        return Str::lower(ltrim(trim($domain), '@'));
    }

    protected function composeFromAddress(string $localPart, string $domain): string
    {
        return Str::lower(trim($localPart).'@'.$this->normalizedDomain($domain));
    }

    protected function splitFromAddress(string $fromAddress): array
    {
        $fromAddress = trim(Str::lower($fromAddress));

        if (str_contains($fromAddress, '@')) {
            return explode('@', $fromAddress, 2);
        }

        return [$fromAddress, ''];
    }

    protected function domainFromEmail(string $email): ?string
    {
        $email = strtolower(trim($email));

        if (! str_contains($email, '@')) {
            return null;
        }

        return explode('@', $email, 2)[1] ?: null;
    }

    protected function syncFromEmails(Brand $brand, string $domain, array $localParts): void
    {
        $domain = $this->normalizedDomain($domain);
        $existingEmails = BrandFromEmail::query()
            ->where('brand_id', $brand->id)
            ->get()
            ->keyBy(fn ($e) => Str::lower(trim($e->from_address)));

        $newAddresses = collect($localParts)
            ->map(fn ($lp) => $this->composeFromAddress($lp, $domain))
            ->all();

        // Delete emails that are no longer in the list
        $existingEmails->each(function (BrandFromEmail $existing) use ($newAddresses): void {
            if (! in_array($existing->from_address, $newAddresses, true)) {
                $existing->delete();
            }
        });

        // Create or preserve emails
        foreach ($localParts as $localPart) {
            $address = $this->composeFromAddress($localPart, $domain);
            $existing = $existingEmails->get($address);

            if ($existing) {
                // Preserve existing email (keep verification status)
                $existing->update(['local_part' => $localPart]);
            } else {
                // Create new email with verification token
                $token = Str::random(64);
                BrandFromEmail::query()->create([
                    'brand_id' => $brand->id,
                    'local_part' => $localPart,
                    'from_address' => $address,
                    'is_approved' => false,
                    'verification_token' => $token,
                    'verification_sent_at' => now(),
                ]);
            }
        }
    }

    /**
     * Send verification emails to brand from-emails.
     */
    protected function sendVerificationEmails(Brand $brand, bool $onlyUnverified = false): void
    {
        $brand->load('brandFromEmails');

        foreach ($brand->brandFromEmails as $fromEmail) {
            if ($onlyUnverified && $fromEmail->is_verified) {
                continue;
            }

            // Ensure the token exists
            if (! $fromEmail->verification_token) {
                $fromEmail->generateVerificationToken();
            }

            try {
                Mail::to($fromEmail->from_address)->send(new EmailVerificationMail($fromEmail));
            } catch (\Throwable $e) {
                // Log error but don't stop the process
                report($e);
            }
        }
    }
}
