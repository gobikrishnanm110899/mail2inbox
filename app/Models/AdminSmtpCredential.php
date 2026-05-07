<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Crypt;

class AdminSmtpCredential extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'label',
        'host',
        'port',
        'username',
        'password',
        'encryption',
        'imap_host',
        'imap_port',
        'imap_encryption',
        'imap_username',
        'imap_password',
        'imap_folder',
        'imap_enabled',
        'from_address',
        'from_name',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
        'port'       => 'integer',
        'imap_port'  => 'integer',
        'imap_enabled' => 'boolean',
    ];

    public function mailSettings(): HasMany
    {
        return $this->hasMany(MailSetting::class, 'active_smtp_credential_id');
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('client_id');
    }

    public static function globalCredential(): ?self
    {
        return static::query()
            ->global()
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->first();
    }

    public function getPasswordAttribute($value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    public function setPasswordAttribute($value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['password'] = $value;
            return;
        }

        $this->attributes['password'] = Crypt::encryptString((string) $value);
    }

    public function getImapPasswordAttribute($value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    public function setImapPasswordAttribute($value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['imap_password'] = $value;
            return;
        }

        $this->attributes['imap_password'] = Crypt::encryptString((string) $value);
    }

    public function getShortLabelAttribute(): string
    {
        return $this->label . ' — ' . $this->host . ':' . $this->port;
    }
}
