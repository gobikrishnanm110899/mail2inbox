<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Client extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getCompanyNameAttribute(): string
    {
        return (string) $this->name;
    }

    public function getCompanyEmailAttribute(): ?string
    {
        return null;
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function companyProfiles(): HasMany
    {
        return $this->hasMany(Company::class, 'client_id');
    }

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class, 'client_id');
    }

    public function primaryCompany(): HasOne
    {
        return $this->hasOne(Company::class, 'client_id')->oldestOfMany();
    }

    public function primaryBrand(): HasOne
    {
        return $this->hasOne(Brand::class, 'client_id')->oldestOfMany();
    }

    public function mailSetting(): HasOneThrough
    {
        return $this->hasOneThrough(MailSetting::class, Company::class, 'client_id', 'client_id', 'id', 'id');
    }

    public function emailLists(): HasManyThrough
    {
        return $this->hasManyThrough(EmailList::class, Company::class, 'client_id', 'company_id', 'id', 'id');
    }

    public function emailContacts(): HasManyThrough
    {
        return $this->hasManyThrough(EmailContact::class, Company::class, 'client_id', 'company_id', 'id', 'id');
    }

    public function emailTemplates(): HasManyThrough
    {
        return $this->hasManyThrough(EmailTemplate::class, Company::class, 'client_id', 'client_id', 'id', 'id');
    }

    public function emailCampaigns(): HasManyThrough
    {
        return $this->hasManyThrough(EmailCampaign::class, Company::class, 'client_id', 'client_id', 'id', 'id');
    }

    public function invoices(): HasManyThrough
    {
        return $this->hasManyThrough(Invoice::class, Company::class, 'client_id', 'client_id', 'id', 'id');
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Company::class, 'client_id', 'client_id', 'id', 'id');
    }

    public function isAdmin(): bool
    {
        return false;
    }

    public function isClient(): bool
    {
        return true;
    }

    public function accountOwnerId(): int
    {
        return (int) $this->id;
    }

    public static function activeCompanyFromSession(): Company
    {
        return Company::activeFromSession();
    }

    public static function activeBrandFromSession(): Brand
    {
        return Brand::activeFromSession();
    }
}

