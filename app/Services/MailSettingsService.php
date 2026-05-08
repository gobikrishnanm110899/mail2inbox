<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\MailSetting;

class MailSettingsService
{
    public const DRIVERS = [
        'smtp',
        'ses',
        'sendmail',
        'log',
        'array',
        'postmark',
        'resend',
        'failover',
        'roundrobin',
    ];

    public const DRIVER_LABELS = [
        'smtp' => 'SMTP',
        'ses' => 'SES',
        'sendmail' => 'Sendmail',
        'log' => 'Log',
        'array' => 'Array',
        'postmark' => 'Postmark',
        'resend' => 'Resend',
        'failover' => 'Failover',
        'roundrobin' => 'Round Robin',
    ];

    public const DRIVER_FIELDS = [
        'smtp' => ['host', 'port', 'username', 'password', 'encryption'],
        'ses' => ['key', 'secret', 'region'],
        'sendmail' => ['path'],
        'log' => ['channel'],
        'array' => [],
        'postmark' => ['token'],
        'resend' => ['token'],
        'failover' => ['mailers'],
        'roundrobin' => ['mailers'],
    ];

    private const SENSITIVE_KEYS = [
        'password',
        'secret',
        'key',
        'token',
    ];

    public function defaults(): array
    {
        $scheme = config('mail.mailers.smtp.scheme');

        return [
            'driver' => config('mail.default', 'log'),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'smtp' => [
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'username' => config('mail.mailers.smtp.username'),
                'password' => config('mail.mailers.smtp.password'),
                'encryption' => $scheme === 'smtps' ? 'ssl' : null,
            ],
            'ses' => [
                'key' => config('services.ses.key'),
                'secret' => config('services.ses.secret'),
                'region' => config('services.ses.region'),
            ],
            'sendmail' => [
                'path' => config('mail.mailers.sendmail.path'),
            ],
            'log' => [
                'channel' => config('mail.mailers.log.channel'),
            ],
            'postmark' => [
                'token' => config('services.postmark.key'),
            ],
            'resend' => [
                'token' => config('services.resend.key'),
            ],
            'failover' => [
                'mailers' => config('mail.mailers.failover.mailers', []),
            ],
            'roundrobin' => [
                'mailers' => config('mail.mailers.roundrobin.mailers', []),
            ],
        ];
    }

    public function saveForClient(Brand $client, array $payload): MailSetting
    {
        $driver = $payload['driver'];
        $config = $this->normalizeConfig($driver, $payload['config'] ?? []);
        $existing = $client->mailSetting;

        if ($existing && $existing->driver === $driver) {
            $config = $this->mergeSensitive($config, $existing->config ?? []);
        }

        if (in_array($driver, ['failover', 'roundrobin'], true)) {
            $config['mailers'] = $this->parseMailers($config['mailers'] ?? []);
        }

        return MailSetting::query()->updateOrCreate(
            ['client_id' => $client->id],
            [
                'driver' => $driver,
                'from_address' => $payload['from_address'],
                'from_name' => $payload['from_name'],
                'config' => $config,
            ],
        );
    }

    public function applyForClient(Brand $client): void
    {
        $this->apply($client->mailSetting);

        if (app()->bound('mail.manager')) {
            app('mail.manager')->forgetMailers();
        }
    }

    public function apply(?MailSetting $setting): void
    {
        if (! $setting) {
            return;
        }

        $driver = $setting->driver;
        $activeSmtp = $setting->activeSmtpCredential;

        // If an active pooled credential exists and driver is SMTP, prioritize it
        if ($activeSmtp && $driver === 'smtp') {
            $config = [
                'host'       => $activeSmtp->host,
                'port'       => $activeSmtp->port,
                'username'   => $activeSmtp->username,
                'password'   => $activeSmtp->password, // Automatically decrypted by Model
                'encryption' => $activeSmtp->encryption,
            ];

            $fromAddress = $setting->from_address ?: ($activeSmtp->from_address ?: config('mail.from.address'));
            $fromName    = $setting->from_name ?: ($activeSmtp->from_name ?: config('mail.from.name'));
        } else {
            $config      = $setting->config ?? [];
            $fromAddress = $setting->from_address;
            $fromName    = $setting->from_name;
        }

        config([
            'mail.default'      => $driver,
            'mail.from.address' => $fromAddress,
            'mail.from.name'    => $fromName,
        ]);

        switch ($driver) {
            case 'smtp':
                config([
                    'mail.mailers.smtp.host'     => $config['host'] ?? config('mail.mailers.smtp.host'),
                    'mail.mailers.smtp.port'     => $config['port'] ?? config('mail.mailers.smtp.port'),
                    'mail.mailers.smtp.username' => $config['username'] ?? config('mail.mailers.smtp.username'),
                    'mail.mailers.smtp.password' => $config['password'] ?? config('mail.mailers.smtp.password'),
                    'mail.mailers.smtp.url'      => null,
                    'mail.mailers.smtp.scheme'   => ($config['encryption'] ?? null) === 'ssl' ? 'smtps' : null,
                    'mail.mailers.smtp.timeout'  => config('mail.mailers.smtp.timeout', 10),
                ]);
                break;

            case 'ses':
                config([
                    'services.ses.key' => $config['key'] ?? config('services.ses.key'),
                    'services.ses.secret' => $config['secret'] ?? config('services.ses.secret'),
                    'services.ses.region' => $config['region'] ?? config('services.ses.region'),
                ]);
                break;

            case 'postmark':
                config([
                    'services.postmark.key' => $config['token'] ?? config('services.postmark.key'),
                ]);
                break;

            case 'resend':
                config([
                    'services.resend.key' => $config['token'] ?? config('services.resend.key'),
                ]);
                break;

            case 'sendmail':
                config([
                    'mail.mailers.sendmail.path' => $config['path'] ?? config('mail.mailers.sendmail.path'),
                ]);
                break;

            case 'log':
                config([
                    'mail.mailers.log.channel' => $config['channel'] ?? config('mail.mailers.log.channel'),
                ]);
                break;

            case 'failover':
                config([
                    'mail.mailers.failover.mailers' => $config['mailers'] ?? config('mail.mailers.failover.mailers', []),
                ]);
                break;

            case 'roundrobin':
                config([
                    'mail.mailers.roundrobin.mailers' => $config['mailers'] ?? config('mail.mailers.roundrobin.mailers', []),
                ]);
                break;
        }
    }

    public function normalizeConfig(string $driver, array $config): array
    {
        $fields = self::DRIVER_FIELDS[$driver] ?? [];
        $normalized = [];

        foreach ($fields as $field) {
            $value = $config[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value === '') {
                $value = null;
            }

            $normalized[$field] = $value;
        }

        if (array_key_exists('port', $normalized) && $normalized['port'] !== null) {
            $normalized['port'] = (int) $normalized['port'];
        }

        if (array_key_exists('encryption', $normalized) && $normalized['encryption'] === null) {
            unset($normalized['encryption']);
        }

        return $normalized;
    }

    public function mergeSensitive(array $config, array $existingConfig): array
    {
        foreach (self::SENSITIVE_KEYS as $key) {
            if (! array_key_exists($key, $config)) {
                continue;
            }

            if ($config[$key] === null || $config[$key] === '') {
                if (isset($existingConfig[$key]) && $existingConfig[$key] !== '') {
                    $config[$key] = $existingConfig[$key];
                }
            }
        }

        return $config;
    }

    public function parseMailers(array|string|null $value): array
    {
        $mailers = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map(static fn ($item) => trim((string) $item), $mailers)));
    }

    public function buildSecretFlags(array $config): array
    {
        $flags = [];

        foreach (self::SENSITIVE_KEYS as $key) {
            $flags[$key] = isset($config[$key]) && $config[$key] !== '';
        }

        return $flags;
    }
}
