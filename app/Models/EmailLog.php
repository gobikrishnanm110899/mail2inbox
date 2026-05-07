<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_BOUNCED = 'bounced';

    protected $fillable = [
        'campaign_id',
        'email',
        'contact_name',
        'status',
        'response',
        'bounce_type',
        'bounce_reason',
        'diagnostic_code',
        'final_recipient',
        'bounce_detected_at',
        'attempt_count',
        'last_attempt_at',
        'sent_at',
        'queued_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'last_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
            'queued_at' => 'datetime',
            'bounce_detected_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'campaign_id');
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => $this->contact_name ?: 'Recipient');
    }

    protected function lastError(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->status === self::STATUS_SENT ? null : $this->response);
    }

    protected function displayStatusKey(): Attribute
    {
        return Attribute::get(fn (): string => $this->statusBucket());
    }

    protected function displayStatusLabel(): Attribute
    {
        return Attribute::get(function (): string {
            return match ($this->statusBucket()) {
                self::STATUS_SENT => 'Sent',
                'retry' => 'Retry Later',
                'queued' => 'Queued',
                self::STATUS_BOUNCED => 'Bounced',
                default => 'Failed',
            };
        });
    }

    protected function displayStatusClasses(): Attribute
    {
        return Attribute::get(function (): string {
            return match ($this->statusBucket()) {
                self::STATUS_SENT => 'bg-emerald-100 text-emerald-700',
                'retry' => 'bg-amber-100 text-amber-700',
                'queued' => 'bg-sky-100 text-sky-700',
                self::STATUS_BOUNCED => 'bg-fuchsia-100 text-fuchsia-700',
                default => 'bg-rose-100 text-rose-700',
            };
        });
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    public function isQueued(): bool
    {
        return $this->status === self::STATUS_PENDING && blank($this->response);
    }

    public function isRetryLater(): bool
    {
        return $this->status === self::STATUS_PENDING && filled($this->response);
    }

    public function needsRetry(): bool
    {
        return $this->isRetryLater();
    }

    private function statusBucket(): string
    {
        if ($this->status === self::STATUS_SENT) {
            return self::STATUS_SENT;
        }

        if ($this->status === self::STATUS_BOUNCED) {
            return self::STATUS_BOUNCED;
        }

        if ($this->isRetryLater()) {
            return 'retry';
        }

        if ($this->status === self::STATUS_PENDING) {
            return 'queued';
        }

        return self::STATUS_FAILED;
    }
}
