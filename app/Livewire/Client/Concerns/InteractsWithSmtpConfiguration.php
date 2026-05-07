<?php

namespace App\Livewire\Client\Concerns;

use App\Models\Brand;

trait InteractsWithSmtpConfiguration
{
    protected function smtpConfigurationState(Brand $client, ?string $senderAddress = null): array
    {
        $client->loadMissing('mailSetting.activeSmtpCredential');

        $setting = $client->mailSetting;
        $hasPreferences = filled($senderAddress) || filled($setting?->from_address);
        $hasCredential = filled($setting?->active_smtp_credential_id) && $setting?->activeSmtpCredential !== null;
        $usesSmtpDriver = ($setting?->driver ?? 'smtp') === 'smtp';
        $approval = $client->senderApprovalState($senderAddress);
        $domainMatches = $this->smtpDomainMatches($setting?->domain_name, $senderAddress ?: $setting?->from_address);
        $ready = $hasPreferences && $hasCredential && $usesSmtpDriver && $approval['ready'] && $domainMatches;

        $message = match (true) {
            ! $hasPreferences => 'SMTP setup is incomplete. Save your mail preferences first, then configure SMTP before starting a campaign.',
            ! $hasCredential => 'SMTP configuration is required before running a campaign. Ask admin to save SMTP for this brand first.',
            ! $usesSmtpDriver => 'SMTP configuration is required before running a campaign. Switch the mail driver back to SMTP in SMTP Settings.',
            ! $approval['ready'] => $approval['message'],
            ! $domainMatches => 'Sender email domain must match the brand SMTP domain.',
            default => 'SMTP is configured and ready.',
        };

        return [
            'ready' => $ready,
            'hasPreferences' => $hasPreferences,
            'hasCredential' => $hasCredential,
            'usesSmtpDriver' => $usesSmtpDriver,
            'domainMatches' => $domainMatches,
            'brandApproved' => $approval['brand_approved'],
            'senderApproved' => $approval['sender_approved'],
            'senderAddress' => $approval['sender_address'],
            'message' => $message,
            'settingsUrl' => route('client.brands.show', ['brand' => $client->id]),
            'actionLabel' => ! $approval['ready'] ? 'Open sender settings' : 'Open SMTP setup',
        ];
    }

    protected function ensureSmtpConfigured(Brand $client, ?string $senderAddress = null): bool
    {
        $state = $this->smtpConfigurationState($client, $senderAddress);

        if ($state['ready']) {
            return true;
        }

        session()->flash('error', $state['message']);

        return false;
    }

    protected function ensureApprovedBrandSender(Brand $client, ?string $senderAddress = null): bool
    {
        $approval = $client->senderApprovalState($senderAddress);

        if ($approval['ready']) {
            return true;
        }

        session()->flash('error', $approval['message']);

        return false;
    }

    protected function smtpDomainMatches(?string $smtpDomain, ?string $senderAddress): bool
    {
        if (blank($smtpDomain) || blank($senderAddress) || ! str_contains((string) $senderAddress, '@')) {
            return true;
        }

        return strtolower(trim((string) $smtpDomain)) === strtolower(explode('@', trim((string) $senderAddress), 2)[1] ?? '');
    }
}
