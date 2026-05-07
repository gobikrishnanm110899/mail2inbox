<?php

namespace App\Services;

use App\Models\AdminSmtpCredential;
use App\Models\EmailLog;
use App\Services\CampaignService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class BounceDetectionService
{
    public function isBounceMessage(string $message): bool
    {
        $lower = Str::lower($message);

        foreach ([
            '550 ',
            '551 ',
            '552 ',
            '553 ',
            '554 ',
            'user unknown',
            'mailbox unavailable',
            'mailbox not found',
            'no such user',
            'recipient address rejected',
            'address not found',
            'domain not found',
            'does not exist',
            'undeliverable',
            'delivery status notification',
            'mail delivery failed',
            'does not comply with addr-spec',
            'rfc 2822',
            'invalid address',
            'invalid email',
        ] as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        return false;
    }

    public function isBounceSubject(string $subject): bool
    {
        $subject = Str::lower($subject);

        foreach ([
            'delivery failed',
            'delivery failure',
            'undelivered mail',
            'undelivered',
            'undeliverable',
            'mail delivery failed',
            'mail delivery subsystem',
            'delivery status notification',
            'returned mail',
            'failure notice',
            'message not delivered',
            'delivery incomplete',
        ] as $needle) {
            if (str_contains($subject, $needle)) {
                return true;
            }
        }

        return false;
    }

    public function classify(string $message): string
    {
        $lower = Str::lower($message);

        return str_contains($lower, 'quota') || str_contains($lower, 'mailbox full')
            ? 'soft'
            : 'hard';
    }

    public function recordZeptoMailWebhook(array $payload): array
    {
        $eventName = Str::lower((string) ($payload['event_name'] ?? ''));

        if (! str_contains($eventName, 'bounce')) {
            return ['ok' => true, 'matched' => false, 'message' => 'Event ignored.'];
        }

        $recipient = $this->recipientFromZeptoMailPayload($payload);

        if (! $recipient) {
            return ['ok' => false, 'matched' => false, 'message' => 'Bounce recipient missing.'];
        }

        $fromAddress = strtolower(trim((string) data_get($payload, 'email_info.from.address', '')));
        $details = (array) data_get($payload, 'event_data.details', []);
        $reason = (string) ($details['reason'] ?? data_get($payload, 'event_message', 'Bounce detected by ZeptoMail webhook.'));
        $diagnostic = (string) ($details['diagnostic_message'] ?? '');
        $bounceType = str_contains($eventName, 'soft') ? 'soft' : 'hard';

        $query = EmailLog::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$recipient])
            ->whereIn('status', [EmailLog::STATUS_SENT, EmailLog::STATUS_PENDING, EmailLog::STATUS_FAILED, EmailLog::STATUS_BOUNCED])
            ->whereHas('campaign', function ($campaignQuery) use ($fromAddress): void {
                if ($fromAddress !== '') {
                    $campaignQuery->whereRaw('LOWER(TRIM(from_address)) = ?', [$fromAddress]);
                }
            })
            ->latest('id');

        $log = $query->first();

        if (! $log) {
            return ['ok' => true, 'matched' => false, 'message' => 'No matching recipient log found.'];
        }

        $log->update([
            'status' => EmailLog::STATUS_BOUNCED,
            'response' => 'Bounce detected by ZeptoMail webhook.',
            'bounce_type' => $bounceType,
            'bounce_reason' => Str::limit($reason, 1000, ''),
            'diagnostic_code' => $diagnostic !== '' ? Str::limit($diagnostic, 1000, '') : null,
            'final_recipient' => $recipient,
            'bounce_detected_at' => Carbon::now(),
        ]);

        if ($log->campaign) {
            app(CampaignService::class)->syncProgress($log->campaign);
        }

        return ['ok' => true, 'matched' => true, 'message' => 'Bounce recorded.'];
    }

    public function recordProviderWebhook(string $provider, array $payload): array
    {
        $provider = Str::lower(trim($provider));

        if ($provider === 'zeptomail') {
            return $this->recordZeptoMailWebhook($payload);
        }

        $normalized = $this->normalizeProviderBouncePayload($provider, $payload);

        if (! $normalized['is_bounce']) {
            return ['ok' => true, 'matched' => false, 'message' => 'Event ignored.'];
        }

        if (! $normalized['recipient']) {
            return ['ok' => false, 'matched' => false, 'message' => 'Bounce recipient missing.'];
        }

        return $this->recordWebhookBounce(
            $normalized['recipient'],
            $normalized['from'],
            $normalized['type'],
            $normalized['reason'],
            $normalized['diagnostic'],
            $normalized['provider'],
        );
    }

    public function checkConfiguredMailboxes(): array
    {
        $checked = 0;
        $bounced = 0;
        $errors = [];
        $addresses = [];

        if (! function_exists('imap_open')) {
            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => ['PHP IMAP extension is not enabled. Enable php_imap in php.ini and restart Apache/PHP.']];
        }

        AdminSmtpCredential::query()
            ->where('imap_enabled', true)
            ->whereNotNull('imap_host')
            ->whereNotNull('imap_username')
            ->whereNotNull('imap_password')
            ->get()
            ->each(function (AdminSmtpCredential $credential) use (&$checked, &$bounced, &$addresses, &$errors): void {
                $result = $this->checkMailbox($credential);
                $checked += $result['checked'];
                $bounced += $result['bounced'];
                $addresses = [...$addresses, ...$result['addresses']];
                $errors = [...$errors, ...$result['errors']];
            });

        $addresses = array_values(array_unique(array_map('strtolower', $addresses)));

        return compact('checked', 'bounced', 'addresses', 'errors');
    }

    protected function checkMailbox(AdminSmtpCredential $credential): array
    {
        $mailbox = sprintf(
            '{%s:%d/imap%s}%s',
            $credential->imap_host,
            (int) ($credential->imap_port ?: 993),
            $credential->imap_encryption && $credential->imap_encryption !== 'none' ? '/'.$credential->imap_encryption : '',
            $credential->imap_folder ?: 'INBOX'
        );

        $stream = @imap_open($mailbox, (string) $credential->imap_username, (string) $credential->imap_password);

        if (! $stream) {
            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => [sprintf(
                'Unable to connect to IMAP mailbox %s: %s',
                (string) $credential->imap_username,
                imap_last_error() ?: 'Unknown IMAP error.'
            )]];
        }

        $checked = 0;
        $bounced = 0;
        $addresses = [];
        $ids = imap_search($stream, 'SINCE "'.now()->subDays(14)->format('d-M-Y').'"') ?: [];
        rsort($ids, SORT_NUMERIC);

        foreach (array_slice($ids, 0, 100) as $id) {
            $checked++;
            $overview = imap_fetch_overview($stream, (string) $id, 0)[0] ?? null;
            $subject = $this->decodeMimeHeader((string) ($overview->subject ?? ''));

            $body = (string) imap_body($stream, (int) $id);
            $text = trim($subject."\n".$body);

            if (! $this->isBounceSubject($subject) && ! $this->isBounceMessage($text)) {
                continue;
            }

            $recipient = $this->extractRecipient($text);
            $log = $this->matchingLog($credential, $text, $recipient);

            if (! $log) {
                continue;
            }

            $recipient = strtolower($recipient ?: $log->email);
            $addresses[] = $recipient;

            $log->update([
                'status' => EmailLog::STATUS_BOUNCED,
                'response' => 'Bounce detected from mailbox.',
                'bounce_type' => $this->classify($text),
                'bounce_reason' => Str::limit($text, 1000, ''),
                'diagnostic_code' => $this->extractDiagnosticCode($text),
                'final_recipient' => strtolower($recipient),
                'bounce_detected_at' => Carbon::now(),
            ]);

            $bounced++;
            if ($log->campaign) {
                app(CampaignService::class)->syncProgress($log->campaign);
            }
        }

        imap_close($stream);

        return ['checked' => $checked, 'bounced' => $bounced, 'addresses' => array_values(array_unique($addresses)), 'errors' => []];
    }

    public function extractRecipient(string $text): ?string
    {
        foreach ([
            '/X-Failed-Recipients:\s*([^\s<>]+)/i',
            '/Final-Recipient:\s*rfc822;\s*([^\s<>]+)/i',
            '/Original-Recipient:\s*rfc822;\s*([^\s<>]+)/i',
            '/Action:\s*failed.*?Final-Recipient:\s*rfc822;\s*([^\s<>]+)/is',
            '/[<\s]([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})[>\s]/i',
        ] as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                return strtolower(trim($matches[1]));
            }
        }

        return null;
    }

    protected function recipientFromZeptoMailPayload(array $payload): ?string
    {
        $to = data_get($payload, 'email_info.to', []);

        foreach ((array) $to as $entry) {
            $address = is_array($entry)
                ? ($entry['address'] ?? data_get($entry, 'email_address.0.address'))
                : null;

            if (is_string($address) && filter_var($address, FILTER_VALIDATE_EMAIL)) {
                return strtolower(trim($address));
            }
        }

        return null;
    }

    protected function normalizeProviderBouncePayload(string $provider, array $payload): array
    {
        if ($provider === 'generic') {
            $provider = Str::lower((string) ($payload['provider'] ?? $payload['source'] ?? 'generic'));
        }

        if ($provider === 'amazon_ses' || $provider === 'ses' || str_contains($provider, 'amazon')) {
            $message = $payload['Message'] ?? $payload['message'] ?? null;
            $messagePayload = is_string($message) ? json_decode($message, true) : null;
            if (is_array($messagePayload)) {
                $payload = $messagePayload;
            }

            $notificationType = Str::lower((string) ($payload['notificationType'] ?? $payload['eventType'] ?? ''));
            $bounce = (array) ($payload['bounce'] ?? []);
            $recipient = data_get($bounce, 'bouncedRecipients.0.emailAddress');
            $reason = (string) (data_get($bounce, 'bouncedRecipients.0.diagnosticCode') ?: data_get($bounce, 'bounceSubType', 'Amazon SES bounce'));
            $type = Str::lower((string) data_get($bounce, 'bounceType', 'Permanent')) === 'transient' ? 'soft' : 'hard';

            return $this->normalizedBounceResult(str_contains($notificationType, 'bounce'), $recipient, '', $type, $reason, $reason, 'Amazon SES');
        }

        if ($provider === 'sendgrid') {
            $event = isset($payload[0]) && is_array($payload[0]) ? $payload[0] : $payload;
            $eventName = Str::lower((string) ($event['event'] ?? ''));
            $reason = (string) ($event['reason'] ?? $event['response'] ?? 'SendGrid bounce');
            $type = str_contains(Str::lower($reason), 'deferred') || str_contains($eventName, 'defer') ? 'soft' : 'hard';

            return $this->normalizedBounceResult(in_array($eventName, ['bounce', 'dropped', 'deferred'], true), $event['email'] ?? null, $event['smtp-id'] ?? '', $type, $reason, $reason, 'SendGrid');
        }

        if ($provider === 'mailgun') {
            $eventData = (array) ($payload['event-data'] ?? $payload);
            $eventName = Str::lower((string) ($eventData['event'] ?? $payload['event'] ?? ''));
            $severity = Str::lower((string) ($eventData['severity'] ?? 'permanent'));
            $reason = (string) (data_get($eventData, 'delivery-status.message') ?: data_get($eventData, 'delivery-status.description') ?: 'Mailgun failed delivery');

            return $this->normalizedBounceResult(in_array($eventName, ['failed', 'permanent_fail', 'temporary_fail'], true), $eventData['recipient'] ?? null, '', $severity === 'temporary' ? 'soft' : 'hard', $reason, $reason, 'Mailgun');
        }

        $eventName = Str::lower((string) ($payload['event'] ?? $payload['type'] ?? ''));
        $recipient = $payload['email'] ?? $payload['recipient'] ?? data_get($payload, 'to.email');
        $reason = (string) ($payload['reason'] ?? $payload['message'] ?? 'Provider bounce');

        return $this->normalizedBounceResult(str_contains($eventName, 'bounce') || str_contains($eventName, 'fail'), $recipient, '', $this->classify($reason), $reason, $reason, Str::headline($provider));
    }

    protected function normalizedBounceResult(bool $isBounce, mixed $recipient, string $from, string $type, string $reason, string $diagnostic, string $provider): array
    {
        $recipient = is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL)
            ? strtolower(trim($recipient))
            : null;

        return [
            'is_bounce' => $isBounce,
            'recipient' => $recipient,
            'from' => strtolower(trim($from)),
            'type' => $type === 'soft' ? 'soft' : 'hard',
            'reason' => $reason,
            'diagnostic' => $diagnostic,
            'provider' => $provider,
        ];
    }

    protected function recordWebhookBounce(string $recipient, string $fromAddress, string $bounceType, string $reason, string $diagnostic, string $provider): array
    {
        $query = EmailLog::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$recipient])
            ->whereIn('status', [EmailLog::STATUS_SENT, EmailLog::STATUS_PENDING, EmailLog::STATUS_FAILED, EmailLog::STATUS_BOUNCED])
            ->whereHas('campaign', function ($campaignQuery) use ($fromAddress): void {
                if ($fromAddress !== '') {
                    $campaignQuery->whereRaw('LOWER(TRIM(from_address)) = ?', [$fromAddress]);
                }
            })
            ->latest('id');

        $log = $query->first();

        if (! $log) {
            return ['ok' => true, 'matched' => false, 'message' => 'No matching recipient log found.'];
        }

        $log->update([
            'status' => EmailLog::STATUS_BOUNCED,
            'response' => 'Bounce detected by '.$provider.' webhook.',
            'bounce_type' => $bounceType,
            'bounce_reason' => Str::limit($reason, 1000, ''),
            'diagnostic_code' => $diagnostic !== '' ? Str::limit($diagnostic, 1000, '') : null,
            'final_recipient' => $recipient,
            'bounce_detected_at' => Carbon::now(),
        ]);

        if ($log->campaign) {
            app(CampaignService::class)->syncProgress($log->campaign);
        }

        return ['ok' => true, 'matched' => true, 'message' => 'Bounce recorded.'];
    }

    protected function matchingLog(AdminSmtpCredential $credential, string $text, ?string $recipient): ?EmailLog
    {
        $query = EmailLog::query()
            ->whereIn('status', [EmailLog::STATUS_SENT, EmailLog::STATUS_PENDING, EmailLog::STATUS_FAILED])
            ->whereHas('campaign', function ($campaignQuery) use ($credential): void {
                $campaignQuery->where('client_id', $credential->client_id);

                if (filled($credential->from_address)) {
                    $campaignQuery->whereRaw('LOWER(TRIM(from_address)) = ?', [strtolower(trim((string) $credential->from_address))]);
                }
            });

        if ($recipient) {
            return (clone $query)
                ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($recipient))])
                ->latest('id')
                ->first();
        }

        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $matches);
        $emails = collect($matches[0] ?? [])
            ->map(fn (string $email): string => strtolower(trim($email, " \t\n\r\0\x0B<>.,;:")))
            ->filter()
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            return null;
        }

        return $query
            ->whereIn('email', $emails->all())
            ->latest('id')
            ->first();
    }

    protected function decodeMimeHeader(string $value): string
    {
        if (! function_exists('imap_mime_header_decode')) {
            return $value;
        }

        $decoded = imap_mime_header_decode($value);

        return collect($decoded)
            ->map(fn ($part): string => (string) ($part->text ?? ''))
            ->implode('');
    }

    protected function extractDiagnosticCode(string $text): ?string
    {
        if (preg_match('/Diagnostic-Code:\s*(.+)/i', $text, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }
}
