<?php

namespace App\Services;

use App\Jobs\ProcessCampaignBatch;
use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampaignService
{
    public const SEND_BATCH_SIZE = 100;
    public const SEND_BATCH_COOLDOWN_SECONDS = 60;
    public const BROWSER_BATCH_SIZE = 100;
    public const QUEUE_NAME = 'campaigns';

    private const MAX_ATTEMPTS = 3;
    private const LOCK_SECONDS = 600;
    private const LIVE_SYNC_EVERY = 5;

    public function __construct(
        protected EmailService $emailService,
        protected BounceDetectionService $bounceDetectionService,
    ) {
    }

    public function startCampaign(EmailCampaign $campaign): EmailCampaign
    {
        return $this->queueCampaign($campaign);
    }

    public function queueCampaign(EmailCampaign $campaign, bool $dispatch = true): EmailCampaign
    {
        $campaign->loadMissing(['template', 'emailList', 'client.mailSetting', 'client.brandFromEmails']);
        $audienceLists = $this->audienceListsForCampaign($campaign);
        $contactsQuery = $this->audienceContactsQuery($campaign);
        $contactsCount = $contactsQuery ? (clone $contactsQuery)->count('contacts.id') : 0;
        $senderAddress = $this->senderAddressForCampaign($campaign);
        $approval = $campaign->client?->senderApprovalState($senderAddress) ?? ['ready' => false];

        if ($campaign->template === null || $audienceLists->isEmpty() || $campaign->client === null || $contactsCount === 0 || blank($senderAddress) || ! $approval['ready']) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_FAILED,
                'total' => $contactsCount,
                'sent' => 0,
                'failed_count' => 0,
                'invalid_count' => 0,
                'scheduled_at' => null,
                'scheduled_timezone' => null,
                'last_finished_at' => now(),
            ]);

            return $campaign->refresh();
        }

        $this->prepareRecipients(
            $campaign,
            $contactsQuery
                ->select(['contacts.id', 'contacts.name', 'contacts.email'])
                ->orderBy('contacts.id')
        );

        $campaign->update([
            'status' => EmailCampaign::STATUS_QUEUED,
            'total' => $contactsCount,
            'sent' => 0,
            'credits_deducted_count' => 0,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => $this->resolveBatchSize($campaign),
            'scheduled_at' => null,
            'scheduled_timezone' => null,
            'last_started_at' => null,
            'last_finished_at' => null,
        ]);

        $campaign = $campaign->refresh();

        if ($dispatch) {
            $this->dispatchProcessing($campaign);
        }

        return $campaign;
    }

    public function processEmails(
        EmailCampaign $campaign,
        ?Collection $recipients = null,
        bool $respectCooldown = true,
        bool $dispatchNext = true,
        ?int $batchLimit = null
    ): EmailCampaign {
        $lock = Cache::lock('campaign-process:'.$campaign->id, self::LOCK_SECONDS);

        if (! $lock->get()) {
            return $campaign->fresh() ?? $campaign;
        }

        try {
            return $this->processEmailsUnlocked($campaign, $recipients, $respectCooldown, $dispatchNext, $batchLimit);
        } finally {
            $lock->release();
        }
    }

    public function processBrowserBatch(EmailCampaign $campaign, ?int $batchSize = null): EmailCampaign
    {
        $batchSize = max(1, $batchSize ?: $this->browserBatchSize());

        return $this->processEmails(
            $campaign,
            null,
            respectCooldown: true,
            dispatchNext: false,
            batchLimit: $batchSize,
        );
    }

    protected function processEmailsUnlocked(
        EmailCampaign $campaign,
        ?Collection $recipients,
        bool $respectCooldown,
        bool $dispatchNext,
        ?int $batchLimit
    ): EmailCampaign {
        $campaign->loadMissing(['template', 'emailList', 'client.mailSetting', 'client.brandFromEmails']);

        $senderAddress = $this->senderAddressForCampaign($campaign);
        $approval = $campaign->client?->senderApprovalState($senderAddress) ?? ['ready' => false];

        if (blank($senderAddress) || ! $approval['ready']) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_FAILED,
                'last_finished_at' => now(),
            ]);

            return $campaign->refresh();
        }

        if ($campaign->status === EmailCampaign::STATUS_PAUSED) {
            return $campaign->refresh();
        }

        if ($campaign->status === EmailCampaign::STATUS_DRAFT) {
            $campaign = $this->queueCampaign($campaign, dispatch: false);
        }

        if (! in_array($campaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING], true)) {
            return $campaign->refresh();
        }

        $campaign->update([
            'status' => EmailCampaign::STATUS_PROCESSING,
            'last_started_at' => $campaign->last_started_at ?? now(),
            'last_finished_at' => null,
        ]);

        if ($respectCooldown) {
            $cooldownSeconds = $this->cooldownRemainingSeconds($campaign);

            if ($cooldownSeconds > 0) {
                $campaign = $this->syncProgress($campaign->fresh() ?? $campaign);

                if ($dispatchNext) {
                    $this->dispatchProcessing($campaign, $cooldownSeconds);
                }

                return $campaign;
            }
        }

        $recipients ??= $this->nextBatch($campaign, $batchLimit ?: $this->resolveBatchSize($campaign));

        if ($recipients->isEmpty()) {
            return $this->syncProgress($campaign);
        }

        $attemptedAt = now();
        $processedInThisBatch = 0;

        foreach ($recipients as $recipient) {
            /** @var EmailLog $recipient */
            $recipient->update(['queued_at' => $attemptedAt]);

            $response = $this->emailService->sendEmail(
                $campaign->client,
                $recipient->email,
                $campaign->template->renderSubjectFor($recipient->contact_name, $recipient->email),
                $campaign->template->renderBodyFor($recipient->contact_name, $recipient->email),
                $campaign->template,
                $campaign->from_address,
            );

            $wasSuccessful = ($response['data']['status'] ?? null) === EmailLog::STATUS_SENT;
            $attemptCount = (int) $recipient->attempt_count + 1;
            $message = (string) ($response['data']['response'] ?? $response['message'] ?? '');

            if ($wasSuccessful) {
                $recipient->update([
                    'status' => EmailLog::STATUS_SENT,
                    'response' => $message,
                    'attempt_count' => $attemptCount,
                    'last_attempt_at' => $attemptedAt,
                    'sent_at' => $attemptedAt,
                    'queued_at' => $attemptedAt,
                ]);
            } else {
                $shouldPause = $this->shouldPauseForProviderIssue($message);

                $isBounce = $this->bounceDetectionService->isBounceMessage($message);

                $recipient->update([
                    'status' => $isBounce
                        ? EmailLog::STATUS_BOUNCED
                        : ($shouldPause || $attemptCount < $this->maxAttempts()
                            ? EmailLog::STATUS_PENDING
                            : EmailLog::STATUS_FAILED),
                    'response' => $message,
                    'bounce_type' => $isBounce ? $this->bounceDetectionService->classify($message) : null,
                    'bounce_reason' => $isBounce ? $message : null,
                    'diagnostic_code' => $isBounce ? $message : null,
                    'final_recipient' => $isBounce ? $recipient->email : null,
                    'bounce_detected_at' => $isBounce ? now() : null,
                    'attempt_count' => $attemptCount,
                    'last_attempt_at' => $attemptedAt,
                    'queued_at' => $attemptedAt,
                ]);

                if ($shouldPause) {
                    $campaign->update([
                        'status' => EmailCampaign::STATUS_PAUSED,
                        'last_finished_at' => now(),
                    ]);

                    break;
                }
            }

            $processedInThisBatch++;

            if (($processedInThisBatch % self::LIVE_SYNC_EVERY) === 0) {
                $campaign = $this->syncProgress($campaign->fresh() ?? $campaign);

                if ($campaign->status === EmailCampaign::STATUS_PAUSED) {
                    break;
                }
            }
        }

        $campaign = $this->syncProgress($campaign->fresh() ?? $campaign);

        if ($dispatchNext && $this->shouldDispatchNextBatch($campaign)) {
            $this->dispatchProcessing($campaign, $this->batchCooldownSeconds());
        }

        return $campaign;
    }

    public function pauseCampaign(EmailCampaign $campaign): EmailCampaign
    {
        if (in_array($campaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING], true)) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_PAUSED,
                'last_finished_at' => now(),
            ]);
        }

        return $campaign->refresh();
    }

    public function resumeCampaign(EmailCampaign $campaign, bool $dispatch = true): EmailCampaign
    {
        $campaign->loadMissing(['template', 'client.mailSetting', 'client.brandFromEmails']);
        $senderAddress = $this->senderAddressForCampaign($campaign);
        $approval = $campaign->client?->senderApprovalState($senderAddress) ?? ['ready' => false];

        if (blank($senderAddress) || ! $approval['ready']) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_FAILED,
                'last_finished_at' => now(),
            ]);

            return $campaign->refresh();
        }

        $campaign->recipients()
            ->where('status', EmailLog::STATUS_PENDING)
            ->whereNotNull('response')
            ->update([
                'response' => null,
                'queued_at' => null,
            ]);

        if ($campaign->status === EmailCampaign::STATUS_PAUSED) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_QUEUED,
                'last_finished_at' => null,
            ]);

            $campaign = $campaign->refresh();

            if ($dispatch) {
                $this->dispatchProcessing($campaign);
            }
        }

        return $campaign->refresh();
    }

    public function restartCampaign(EmailCampaign $campaign, bool $dispatch = true): EmailCampaign
    {
        $campaign->recipients()->delete();

        $campaign->update([
            'status' => EmailCampaign::STATUS_DRAFT,
            'total' => 0,
            'sent' => 0,
            'credits_deducted_count' => 0,
            'failed_count' => 0,
            'scheduled_at' => null,
            'scheduled_timezone' => null,
            'last_started_at' => null,
            'last_finished_at' => null,
        ]);

        return $this->queueCampaign($campaign->refresh(), dispatch: $dispatch);
    }

    public function syncProgress(EmailCampaign $campaign): EmailCampaign
    {
        $stats = $campaign->recipients()
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent_total', [EmailLog::STATUS_SENT])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_total', [EmailLog::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? AND response IS NOT NULL AND response != ? THEN 1 ELSE 0 END), 0) as retry_total', [EmailLog::STATUS_PENDING, ''])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed_total', [EmailLog::STATUS_FAILED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as bounced_total', [EmailLog::STATUS_BOUNCED])
            ->first();

        $sent = (int) ($stats?->sent_total ?? 0);
        $pending = (int) ($stats?->pending_total ?? 0);
        $retry = (int) ($stats?->retry_total ?? 0);
        $failed = (int) ($stats?->failed_total ?? 0);
        $bounced = (int) ($stats?->bounced_total ?? 0);
        $waiting = max(0, $pending - $retry);

        $this->deductCreditsForSentEmails($campaign, $sent);

        $attributes = [
            'sent' => $sent,
            'failed_count' => $failed,
        ];

        if ($sent === 0 && $pending === 0 && $failed === 0 && $bounced === 0 && (int) $campaign->total > 0) {
            $campaign->update($attributes);

            return $campaign->refresh();
        }

        if ($pending === 0) {
            if ($sent === 0 && $failed === 0 && $bounced === 0 && $campaign->status === EmailCampaign::STATUS_FAILED) {
                $attributes['status'] = EmailCampaign::STATUS_FAILED;
            } else {
                $attributes['status'] = $sent === 0 && $failed > 0
                    ? EmailCampaign::STATUS_FAILED
                    : ($failed > 0 ? EmailCampaign::STATUS_COMPLETED_WITH_ERRORS : EmailCampaign::STATUS_COMPLETED);
            }

            $attributes['last_finished_at'] = $campaign->last_finished_at ?? now();
        } elseif ($waiting === 0 && $retry > 0) {
            $attributes['status'] = EmailCampaign::STATUS_PAUSED;
            $attributes['last_finished_at'] = $campaign->last_finished_at ?? now();
        } elseif ($campaign->status !== EmailCampaign::STATUS_PAUSED) {
            $attributes['status'] = EmailCampaign::STATUS_PROCESSING;
            $attributes['last_finished_at'] = null;
        }

        $campaign->update($attributes);

        return $campaign->refresh();
    }

    protected function deductCreditsForSentEmails(EmailCampaign $campaign, int $sent): void
    {
        if ($sent <= 0) {
            return;
        }

        DB::transaction(function () use ($campaign, $sent): void {
            $lockedCampaign = EmailCampaign::query()
                ->lockForUpdate()
                ->find($campaign->id);

            if (! $lockedCampaign) {
                return;
            }

            $alreadyDeducted = (int) ($lockedCampaign->credits_deducted_count ?? 0);
            $deductNow = max(0, $sent - $alreadyDeducted);

            if ($deductNow === 0) {
                return;
            }

            $brand = Company::query()
                ->lockForUpdate()
                ->find($lockedCampaign->client_id);

            if ($brand) {
                if ($brand->client_id) {
                    $account = Client::query()
                        ->lockForUpdate()
                        ->find($brand->client_id);

                    if ($account) {
                        $beforeCredits = (int) $account->credits;
                        $afterCredits = max(0, $beforeCredits - $deductNow);

                        $account->forceFill([
                            'credits' => $afterCredits,
                        ])->save();

                        $lockedCampaign->forceFill([
                            'credit_balance_before' => $lockedCampaign->credit_balance_before ?? $beforeCredits,
                            'credit_balance_after' => $afterCredits,
                        ])->save();
                    }
                }
            }

            $lockedCampaign->forceFill([
                'credits_deducted_count' => $alreadyDeducted + $deductNow,
            ])->save();
        });
    }

    public function nextBatch(EmailCampaign $campaign, ?int $limit = null): Collection
    {
        return $this->waitingRecipientsQuery($campaign)
            ->orderBy('id')
            ->limit($limit ?: $this->resolveBatchSize($campaign))
            ->get();
    }

    public function dispatchCampaign(EmailCampaign $campaign, int $delaySeconds = 0): bool
    {
        return $this->dispatchProcessing($campaign, $delaySeconds);
    }

    public function browserBatchSize(): int
    {
        return max(1, (int) config('bulkmail.browser_batch_size', self::BROWSER_BATCH_SIZE));
    }

    protected function waitingRecipientsQuery(EmailCampaign $campaign)
    {
        return $campaign->recipients()
            ->where('status', EmailLog::STATUS_PENDING)
            ->where(function ($query): void {
                $query->whereNull('response')
                    ->orWhere('response', '');
            });
    }

    protected function retryRecipientsQuery(EmailCampaign $campaign)
    {
        return $campaign->recipients()
            ->where('status', EmailLog::STATUS_PENDING)
            ->whereNotNull('response')
            ->where('response', '!=', '');
    }

    protected function prepareRecipients(EmailCampaign $campaign, Builder $contactsQuery): void
    {
        $campaign->recipients()->delete();

        $buffer = [];
        $timestamp = now();

        foreach ($contactsQuery->cursor() as $contact) {
            /** @var EmailContact $contact */
            if ($contact->isUnsubscribed()) {
                continue;
            }

            $buffer[] = [
                'campaign_id' => $campaign->id,
                'email' => $contact->email,
                'contact_name' => $contact->name,
                'status' => EmailLog::STATUS_PENDING,
                'response' => null,
                'attempt_count' => 0,
                'last_attempt_at' => null,
                'sent_at' => null,
                'queued_at' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            if (count($buffer) >= 500) {
                EmailLog::query()->insert($buffer);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            EmailLog::query()->insert($buffer);
        }
    }

    protected function resolveBatchSize(EmailCampaign $campaign): int
    {
        return self::SEND_BATCH_SIZE;
    }

    public function audienceListsForCampaign(EmailCampaign $campaign): Collection
    {
        $listIds = $campaign->audienceListIds();

        if ($listIds === []) {
            return collect();
        }

        return EmailList::query()
            ->where('company_id', $campaign->client_id)
            ->whereIn('id', $listIds)
            ->withCount('contacts')
            ->orderBy('name')
            ->get();
    }

    public function audienceContactsCount(EmailCampaign $campaign): int
    {
        $contactsQuery = $this->audienceContactsQuery($campaign);

        return $contactsQuery ? (clone $contactsQuery)->count('contacts.id') : 0;
    }

    protected function audienceContactsQuery(EmailCampaign $campaign): ?Builder
    {
        $listIds = $campaign->audienceListIds();

        if ($listIds === []) {
            return null;
        }

        return EmailContact::query()
            ->where('company_id', $campaign->client_id)
            ->whereHas('emailLists', fn (Builder $query) => $query->whereIn('lists.id', $listIds))
            ->select(['contacts.id', 'contacts.name', 'contacts.email', 'contacts.status', 'contacts.unsubscribed_at'])
            ->distinct('contacts.id')
            ->orderBy('contacts.id');
    }

    protected function cooldownRemainingSeconds(EmailCampaign $campaign): int
    {
        $latestQueuedAt = $campaign->recipients()
            ->whereNotNull('queued_at')
            ->max('queued_at');

        if (! $latestQueuedAt) {
            return 0;
        }

        $availableAt = Carbon::parse($latestQueuedAt)->addSeconds($this->batchCooldownSeconds());

        if ($availableAt->lte(now())) {
            return 0;
        }

        return now()->diffInSeconds($availableAt);
    }

    protected function shouldDispatchNextBatch(EmailCampaign $campaign): bool
    {
        return in_array($campaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING], true)
            && $this->waitingRecipientsQuery($campaign)->exists();
    }

    protected function batchCooldownSeconds(): int
    {
        return max(0, (int) config('bulkmail.background_cooldown_seconds', self::SEND_BATCH_COOLDOWN_SECONDS));
    }

    protected function maxAttempts(): int
    {
        return max(1, (int) config('bulkmail.max_send_attempts', self::MAX_ATTEMPTS));
    }

    protected function shouldPauseForProviderIssue(string $message): bool
    {
        $message = Str::lower($message);

        foreach ([
            'daily user sending limit exceeded',
            'sending limit exceeded',
            'quota exceeded',
            'authentication failed',
            'invalid login',
            'username and password not accepted',
            'not authorized',
        ] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }

    protected function dispatchProcessing(EmailCampaign $campaign, int $delaySeconds = 0): bool
    {
        if (! $campaign->canProcess()) {
            return false;
        }

        $dispatch = ProcessCampaignBatch::dispatch($campaign->id)
            ->onQueue(self::QUEUE_NAME);

        if ($delaySeconds > 0) {
            $dispatch->delay(now()->addSeconds($delaySeconds));
        }

        return true;
    }

    protected function senderAddressForCampaign(EmailCampaign $campaign): string
    {
        return strtolower(trim((string) $campaign->from_address));
    }
}
