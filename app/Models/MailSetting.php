<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Crypt;

class MailSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'driver',
        'from_address',
        'from_name',
        'domain_name',
        'active_smtp_credential_id',
        'config',
    ];

    protected $casts = [
        'config' => 'array',
    ];

    protected array $sensitiveConfigKeys = [
        'password',
        'secret',
        'key',
        'token',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'client_id');
    }

    public function activeSmtpCredential(): BelongsTo
    {
        return $this->belongsTo(AdminSmtpCredential::class, 'active_smtp_credential_id');
    }

    public function getConfigAttribute($value): array
    {
        $decoded = is_array($value) ? $value : json_decode($value ?: '[]', true);

        if (! is_array($decoded)) {
            $decoded = [];
        }

        return $this->decryptConfig($decoded);
    }

    public function setConfigAttribute($value): void
    {
        $payload = is_array($value) ? $value : [];

        $this->attributes['config'] = json_encode($this->encryptConfig($payload));
    }

    protected function encryptConfig(array $config): array
    {
        $encrypted = [];

        foreach ($config as $key => $value) {
            if ($value === null || $value === '') {
                $encrypted[$key] = $value;
                continue;
            }

            if (in_array($key, $this->sensitiveConfigKeys, true)) {
                $encrypted[$key] = Crypt::encryptString((string) $value);
                continue;
            }

            $encrypted[$key] = $value;
        }

        return $encrypted;
    }

    protected function decryptConfig(array $config): array
    {
        $decrypted = [];

        foreach ($config as $key => $value) {
            if ($value === null || $value === '') {
                $decrypted[$key] = $value;
                continue;
            }

            if (in_array($key, $this->sensitiveConfigKeys, true)) {
                try {
                    $decrypted[$key] = Crypt::decryptString((string) $value);
                } catch (DecryptException $exception) {
                    $decrypted[$key] = $value;
                }

                continue;
            }

            $decrypted[$key] = $value;
        }

        return $decrypted;
    }
}
