<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

class Brand extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'brands';

    public function casts(): array
    {
        return [
            'credits' => 'integer',
            'is_approved' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function mailSetting(): HasOne
    {
        return $this->hasOne(MailSetting::class, 'client_id');
    }

    public function brandFromEmails(): HasMany
    {
        return $this->hasMany(BrandFromEmail::class, 'brand_id');
    }

    public function approvedBrandFromEmails(): HasMany
    {
        return $this->brandFromEmails()->where('is_approved', true);
    }

    public function emailLists(): HasMany
    {
        return $this->hasMany(EmailList::class, 'company_id');
    }

    public function emailContacts(): HasMany
    {
        return $this->hasMany(EmailContact::class, 'company_id');
    }

    public function emailTemplates(): HasMany
    {
        return $this->hasMany(EmailTemplate::class, 'client_id');
    }

    public function emailCampaigns(): HasMany
    {
        return $this->hasMany(EmailCampaign::class, 'client_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'client_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'client_id');
    }

    public function getCompanyNameAttribute(): string
    {
        return (string) $this->name;
    }

    public function getCompanyEmailAttribute(): ?string
    {
        return $this->email;
    }

    public function getBrandNameAttribute(): string
    {
        return (string) $this->name;
    }

    public function getBrandEmailAttribute(): ?string
    {
        return $this->email;
    }

    public function senderApprovalState(?string $senderAddress = null): array
    {
        $this->loadMissing(['mailSetting', 'brandFromEmails']);

        $senderAddress = strtolower(trim((string) ($senderAddress ?: $this->mailSetting?->from_address ?: $this->email)));
        $matchingFromEmail = $this->brandFromEmails
            ->first(fn (BrandFromEmail $fromEmail): bool => strtolower(trim((string) $fromEmail->from_address)) === $senderAddress);

        if (! $this->is_approved) {
            return [
                'ready' => false,
                'sender_address' => $senderAddress,
                'brand_approved' => false,
                'sender_approved' => false,
                'message' => 'This brand is pending admin approval. Campaign start is blocked until admin approves the brand.',
            ];
        }

        if ($senderAddress === '' || $matchingFromEmail === null) {
            return [
                'ready' => false,
                'sender_address' => $senderAddress,
                'brand_approved' => true,
                'sender_approved' => false,
                'message' => 'The current sender email is not registered in this brand. Update the brand sender list before starting a campaign.',
            ];
        }

        if (! $matchingFromEmail->is_approved) {
            return [
                'ready' => false,
                'sender_address' => $senderAddress,
                'brand_approved' => true,
                'sender_approved' => false,
                'message' => 'The current sender email is pending admin approval. Only approved sender emails can start campaigns.',
            ];
        }

        return [
            'ready' => true,
            'sender_address' => $senderAddress,
            'brand_approved' => true,
            'sender_approved' => true,
            'message' => 'Brand and sender email are approved.',
        ];
    }

    public static function activeFromSession(): static
    {
        /** @var Client|null $account */
        $account = Auth::guard('client')->user();

        abort_unless($account, 403);

        $activeBrandId = (int) (session('active_company_id') ?: 0);

        $brandQuery = static::query()->where('client_id', $account->id);

        $firstBrand = (clone $brandQuery)
            ->orderBy('id')
            ->first();

        $activeBrand = (clone $brandQuery)
            ->whereKey($activeBrandId)
            ->first();

        $activeBrand ??= $firstBrand;

        abort_unless($activeBrand, 404, 'Brand workspace not found.');

        session()->put('client_account_id', $account->id);
        session()->put('client_account_name', $account->name);
        session()->put('client_account_email', $account->email);
        session()->put('client_account_phone', $account->phone);
        session()->put('active_company_id', $activeBrand->id);

        return $activeBrand;
    }
}
