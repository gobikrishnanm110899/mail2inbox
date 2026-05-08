<?php

namespace App\Services;

use App\Models\AdminSmtpCredential;
use App\Models\EmailLog;
use App\Services\CampaignService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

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

        if (isset($payload[0]) && is_array($payload[0])) {
            $results = collect($payload)
                ->filter(fn ($event): bool => is_array($event))
                ->map(fn (array $event): array => $this->recordProviderWebhook($provider, $event));

            return [
                'ok' => ! $results->contains(fn (array $result): bool => ! ($result['ok'] ?? false)),
                'matched' => $results->contains(fn (array $result): bool => (bool) ($result['matched'] ?? false)),
                'message' => sprintf(
                    'Processed %d event(s), matched %d bounce event(s).',
                    $results->count(),
                    $results->filter(fn (array $result): bool => (bool) ($result['matched'] ?? false))->count()
                ),
                'results' => $results->values()->all(),
            ];
        }

        $normalized = $this->normalizeProviderBouncePayload($provider, $payload);
        if ($provider === 'generic') {
            $normalized['provider_key'] = 'generic';
        }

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
            $normalized['provider_key'],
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
        $this->applyImapTimeouts();

        $mailbox = sprintf(
            '{%s:%d/imap%s}%s',
            $credential->imap_host,
            (int) ($credential->imap_port ?: 993),
            $this->imapConnectionFlags((string) ($credential->imap_encryption ?: 'ssl')),
            $credential->imap_folder ?: 'INBOX'
        );

        $socketError = $this->mailboxSocketError($credential);
        if ($socketError !== null) {
            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => [$socketError]];
        }

        if (Str::lower((string) $credential->imap_host) === 'imap.gmail.com') {
            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => ['Gmail IMAP is reachable but did not respond to PHP IMAP/cURL in time. Confirm Gmail IMAP is enabled and save a Gmail app password; if it still fails, the PHP/XAMPP runtime cannot read Gmail IMAP on this server.']];
        }

        if ($curlResult = $this->checkMailboxViaCurl($credential)) {
            return $curlResult;
        }

        if ($socketResult = $this->checkMailboxViaSocket($credential)) {
            return $socketResult;
        }

        $stream = @imap_open($mailbox, (string) $credential->imap_username, (string) $credential->imap_password, 0, 1);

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
        $ids = $this->bounceCandidateMessageIds($stream);
        rsort($ids, SORT_NUMERIC);

        foreach (array_slice($ids, 0, 30) as $id) {
            $checked++;
            $overview = imap_fetch_overview($stream, (string) $id, 0)[0] ?? null;
            $subject = $this->decodeMimeHeader((string) ($overview->subject ?? ''));

            $body = $this->messageText($stream, (int) $id);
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

    protected function checkMailboxViaSocket(AdminSmtpCredential $credential): ?array
    {
        $host = (string) $credential->imap_host;
        $port = (int) ($credential->imap_port ?: 993);
        $connectHost = $this->ipv4Host($host);
        $usesEncryptedSocket = in_array(Str::lower((string) $credential->imap_encryption), ['ssl', 'tls'], true);
        $remote = sprintf('tcp://%s:%d', $connectHost, $port);
        $errno = 0;
        $error = '';
        $context = stream_context_create([
            'ssl' => [
                'peer_name' => $host,
                'SNI_enabled' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        $stream = @stream_socket_client($remote, $errno, $error, 8, STREAM_CLIENT_CONNECT, $context);

        if (! is_resource($stream)) {
            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => [sprintf('Unable to connect to IMAP mailbox %s: %s', (string) $credential->imap_username, $error ?: 'connection failed')]];
        }

        stream_set_timeout($stream, 8);

        if ($usesEncryptedSocket && ! @stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($stream);

            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => ['Unable to start TLS for IMAP mailbox '.(string) $credential->imap_username.'.']];
        }

        try {
            $this->readImapResponse($stream);
            $login = $this->imapCommand($stream, 'LOGIN '.$this->imapQuote((string) $credential->imap_username).' '.$this->imapQuote((string) $credential->imap_password));
            if (! $this->imapResponseOk($login)) {
                fclose($stream);

                return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => ['IMAP login failed for '.(string) $credential->imap_username.'. Use a valid app password and make sure IMAP is enabled.']];
            }

            $select = $this->imapCommand($stream, 'SELECT '.$this->imapQuote((string) ($credential->imap_folder ?: 'INBOX')));
            if (! $this->imapResponseOk($select)) {
                fclose($stream);

                return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => ['Unable to open IMAP folder '.(string) ($credential->imap_folder ?: 'INBOX').'.']];
            }

            $ids = $this->socketBounceCandidateMessageIds($stream);
            rsort($ids, SORT_NUMERIC);

            $checked = 0;
            $bounced = 0;
            $addresses = [];

            foreach (array_slice($ids, 0, 30) as $id) {
                $checked++;
                $raw = $this->imapCommand($stream, 'FETCH '.$id.' BODY.PEEK[]<0.20000>');
                $subject = $this->decodeMimeHeader($this->headerValue($raw, 'Subject'));
                $text = trim($subject."\n".$raw);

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

            $this->imapCommand($stream, 'LOGOUT');
            fclose($stream);

            return ['checked' => $checked, 'bounced' => $bounced, 'addresses' => array_values(array_unique($addresses)), 'errors' => []];
        } catch (Throwable $exception) {
            if (is_resource($stream)) {
                fclose($stream);
            }

            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => ['IMAP scan failed for '.(string) $credential->imap_username.': '.$exception->getMessage()]];
        }
    }

    protected function checkMailboxViaCurl(AdminSmtpCredential $credential): ?array
    {
        if (! function_exists('curl_init')) {
            return null;
        }

        $host = (string) $credential->imap_host;
        $folder = rawurlencode((string) ($credential->imap_folder ?: 'INBOX'));
        $baseUrl = sprintf('imaps://%s/%s/', $host, $folder);
        $ids = $this->curlBounceCandidateMessageIds($credential, $baseUrl);

        if ($ids === null) {
            return ['checked' => 0, 'bounced' => 0, 'addresses' => [], 'errors' => ['IMAP scan failed for '.(string) $credential->imap_username.'. Gmail did not respond before timeout. Confirm IMAP is enabled and the saved password is a Gmail app password.']];
        }

        $checked = 0;
        $bounced = 0;
        $addresses = [];

        foreach (array_slice($ids, 0, 30) as $id) {
            $checked++;
            $raw = $this->curlImapRequest($credential, $baseUrl, 'FETCH '.$id.' BODY.PEEK[]<0.20000>');
            if ($raw === null) {
                continue;
            }

            $subject = $this->decodeMimeHeader($this->headerValue($raw, 'Subject'));
            $text = trim($subject."\n".$raw);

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

        return ['checked' => $checked, 'bounced' => $bounced, 'addresses' => array_values(array_unique($addresses)), 'errors' => []];
    }

    protected function curlBounceCandidateMessageIds(AdminSmtpCredential $credential, string $baseUrl): ?array
    {
        $since = now()->subDays(14)->format('d-M-Y');
        $criteria = [
            'FROM "mailer-daemon" SINCE "'.$since.'"',
        ];

        $ids = [];
        foreach ($criteria as $criterion) {
            $response = $this->curlImapRequest($credential, $baseUrl, 'SEARCH '.$criterion);
            if ($response === null) {
                return null;
            }

            if (preg_match('/^\* SEARCH\s+(.+)$/mi', $response, $matches)) {
                $ids = [
                    ...$ids,
                    ...preg_split('/\s+/', trim($matches[1])),
                ];
            }
        }

        return collect($ids)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    protected function curlImapRequest(AdminSmtpCredential $credential, string $baseUrl, string $request): ?string
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $baseUrl,
            CURLOPT_USERNAME => (string) $credential->imap_username,
            CURLOPT_PASSWORD => (string) $credential->imap_password,
            CURLOPT_CUSTOMREQUEST => $request,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_LOW_SPEED_LIMIT => 1,
            CURLOPT_LOW_SPEED_TIME => 3,
        ]);

        $multi = curl_multi_init();
        curl_multi_add_handle($multi, $ch);
        $running = null;
        $startedAt = microtime(true);

        do {
            curl_multi_exec($multi, $running);
            if ($running) {
                curl_multi_select($multi, 0.25);
            }

            if ((microtime(true) - $startedAt) > 3.5) {
                curl_multi_remove_handle($multi, $ch);
                curl_multi_close($multi);
                curl_close($ch);

                return null;
            }
        } while ($running);

        $response = curl_multi_getcontent($ch);
        $failed = $response === false || curl_errno($ch) !== 0;
        curl_multi_remove_handle($multi, $ch);
        curl_multi_close($multi);
        curl_close($ch);

        return $failed ? null : (string) $response;
    }

    protected function bounceCandidateMessageIds($stream): array
    {
        $since = now()->subDays(14)->format('d-M-Y');
        $criteria = [
            'FROM "mailer-daemon" SINCE "'.$since.'"',
        ];

        $ids = [];
        foreach ($criteria as $criterion) {
            $matches = imap_search($stream, $criterion) ?: [];
            $ids = [...$ids, ...$matches];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    protected function messageText($stream, int $id): string
    {
        $parts = [
            @imap_fetchbody($stream, $id, '1'),
            @imap_fetchbody($stream, $id, '1.1'),
            @imap_fetchbody($stream, $id, '2'),
        ];

        $text = trim(implode("\n", array_filter(array_map('strval', $parts))));

        return $text !== '' ? $text : (string) @imap_body($stream, $id);
    }

    protected function socketBounceCandidateMessageIds($stream): array
    {
        $since = now()->subDays(14)->format('d-M-Y');
        $criteria = [
            'FROM "mailer-daemon" SINCE "'.$since.'"',
            'FROM "postmaster" SINCE "'.$since.'"',
            'SUBJECT "Undeliverable" SINCE "'.$since.'"',
            'SUBJECT "Delivery Status Notification" SINCE "'.$since.'"',
            'SUBJECT "Mail delivery failed" SINCE "'.$since.'"',
            'SUBJECT "Delivery failed" SINCE "'.$since.'"',
            'SUBJECT "Message not delivered" SINCE "'.$since.'"',
        ];

        $ids = [];
        foreach ($criteria as $criterion) {
            $response = $this->imapCommand($stream, 'SEARCH '.$criterion);
            if (preg_match('/^\* SEARCH\s+(.+)$/mi', $response, $matches)) {
                $ids = [
                    ...$ids,
                    ...preg_split('/\s+/', trim($matches[1])),
                ];
            }
        }

        return collect($ids)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    protected function imapCommand($stream, string $command): string
    {
        static $counter = 0;
        $counter++;
        $tag = 'A'.str_pad((string) $counter, 4, '0', STR_PAD_LEFT);

        fwrite($stream, $tag.' '.$command."\r\n");

        return $this->readImapResponse($stream, $tag);
    }

    protected function readImapResponse($stream, ?string $tag = null): string
    {
        $response = '';

        while (! feof($stream)) {
            $line = fgets($stream, 8192);
            if ($line === false) {
                break;
            }

            $response .= $line;

            if (preg_match('/\{(\d+)\}\r?\n$/', $line, $matches)) {
                $bytes = (int) $matches[1];
                $read = 0;
                while ($read < $bytes && ! feof($stream)) {
                    $chunkSize = min(8192, $bytes - $read);
                    $chunk = fread($stream, $chunkSize);
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $read += strlen($chunk);
                    if (strlen($response) < 25000) {
                        $response .= $chunk;
                    }
                }
            }

            if ($tag !== null && str_starts_with($line, $tag.' ')) {
                break;
            }

            $meta = stream_get_meta_data($stream);
            if (! empty($meta['timed_out'])) {
                throw new \RuntimeException('IMAP read timed out.');
            }
        }

        return $response;
    }

    protected function imapQuote(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    protected function imapResponseOk(string $response): bool
    {
        return (bool) preg_match('/^A\d+\s+OK\b/mi', $response);
    }

    protected function headerValue(string $message, string $header): string
    {
        if (preg_match('/^'.preg_quote($header, '/').':\s*(.+)$/mi', $message, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }

    protected function applyImapTimeouts(): void
    {
        @ini_set('default_socket_timeout', '8');

        if (! function_exists('imap_timeout')) {
            return;
        }

        foreach ([
            defined('IMAP_OPENTIMEOUT') ? constant('IMAP_OPENTIMEOUT') : 1,
            defined('IMAP_READTIMEOUT') ? constant('IMAP_READTIMEOUT') : 2,
            defined('IMAP_WRITETIMEOUT') ? constant('IMAP_WRITETIMEOUT') : 3,
            defined('IMAP_CLOSETIMEOUT') ? constant('IMAP_CLOSETIMEOUT') : 4,
        ] as $timeoutType) {
            imap_timeout($timeoutType, 8);
        }
    }

    protected function imapConnectionFlags(string $encryption): string
    {
        return match (Str::lower(trim($encryption))) {
            'ssl' => '/ssl/novalidate-cert',
            'tls' => '/tls/novalidate-cert',
            default => '/notls',
        };
    }

    protected function mailboxSocketError(AdminSmtpCredential $credential): ?string
    {
        $host = (string) $credential->imap_host;
        $port = (int) ($credential->imap_port ?: 993);
        $errno = 0;
        $error = '';
        $socket = @fsockopen($this->ipv4Host($host), $port, $errno, $error, 5);

        if (! $socket) {
            return sprintf('Unable to connect to IMAP host %s:%d: %s', $host, $port, $error ?: 'connection timed out');
        }

        fclose($socket);

        return null;
    }

    protected function ipv4Host(string $host): string
    {
        $addresses = gethostbynamel($host);

        return is_array($addresses) && isset($addresses[0]) ? $addresses[0] : $host;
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
            $from = (string) ($payload['mail']['source'] ?? data_get($payload, 'mail.commonHeaders.from.0', ''));

            return $this->normalizedBounceResult(str_contains($notificationType, 'bounce'), $recipient, $from, $type, $reason, $reason, 'Amazon SES', 'amazon_ses');
        }

        if ($provider === 'sendgrid') {
            $event = $payload;
            $eventName = Str::lower((string) ($event['event'] ?? ''));
            $reason = (string) ($event['reason'] ?? $event['response'] ?? 'SendGrid bounce');
            $type = str_contains(Str::lower($reason), 'deferred') || str_contains($eventName, 'defer') ? 'soft' : 'hard';
            $from = (string) ($event['from'] ?? $event['sender'] ?? '');

            return $this->normalizedBounceResult(in_array($eventName, ['bounce', 'dropped', 'deferred'], true), $event['email'] ?? null, $from, $type, $reason, $reason, 'SendGrid', 'sendgrid');
        }

        if ($provider === 'mailgun') {
            $eventData = (array) ($payload['event-data'] ?? $payload);
            $eventName = Str::lower((string) ($eventData['event'] ?? $payload['event'] ?? ''));
            $severity = Str::lower((string) ($eventData['severity'] ?? 'permanent'));
            $reason = (string) (data_get($eventData, 'delivery-status.message') ?: data_get($eventData, 'delivery-status.description') ?: 'Mailgun failed delivery');
            $from = (string) ($eventData['sender'] ?? data_get($eventData, 'message.headers.from', ''));

            return $this->normalizedBounceResult(in_array($eventName, ['failed', 'permanent_fail', 'temporary_fail'], true), $eventData['recipient'] ?? null, $from, $severity === 'temporary' ? 'soft' : 'hard', $reason, $reason, 'Mailgun', 'mailgun');
        }

        $eventName = Str::lower((string) ($payload['event'] ?? $payload['type'] ?? ''));
        $recipient = $payload['email'] ?? $payload['recipient'] ?? data_get($payload, 'to.email');
        $reason = (string) ($payload['reason'] ?? $payload['message'] ?? 'Provider bounce');
        $from = (string) ($payload['from'] ?? data_get($payload, 'from.email', ''));

        return $this->normalizedBounceResult(str_contains($eventName, 'bounce') || str_contains($eventName, 'fail'), $recipient, $from, $this->classify($reason), $reason, $reason, Str::headline($provider), $provider);
    }

    protected function normalizedBounceResult(bool $isBounce, mixed $recipient, string $from, string $type, string $reason, string $diagnostic, string $provider, string $providerKey): array
    {
        $recipient = is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL)
            ? strtolower(trim($recipient))
            : null;
        $from = trim($from);

        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $from, $matches)) {
            $from = strtolower($matches[0]);
        } else {
            $from = '';
        }

        return [
            'is_bounce' => $isBounce,
            'recipient' => $recipient,
            'from' => $from,
            'type' => $type === 'soft' ? 'soft' : 'hard',
            'reason' => $reason,
            'diagnostic' => $diagnostic,
            'provider' => $provider,
            'provider_key' => Str::lower($providerKey),
        ];
    }

    protected function recordWebhookBounce(string $recipient, string $fromAddress, string $bounceType, string $reason, string $diagnostic, string $provider, string $providerKey): array
    {
        $query = EmailLog::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$recipient])
            ->whereIn('status', [EmailLog::STATUS_SENT, EmailLog::STATUS_PENDING, EmailLog::STATUS_FAILED, EmailLog::STATUS_BOUNCED])
            ->whereHas('campaign', function ($campaignQuery) use ($fromAddress, $providerKey): void {
                $campaignQuery->whereHas('client.mailSetting', function ($mailSettingQuery) use ($providerKey): void {
                    $mailSettingQuery->where('config', 'like', '%"provider":"'.$providerKey.'"%')
                        ->orWhere('config', 'like', '%"webhook_provider":"'.$providerKey.'"%');
                });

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
