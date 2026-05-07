<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaign extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_COMPLETED_WITH_ERRORS = 'completed_with_errors';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'client_id',
        'template_id',
        'list_id',
        'list_ids',
        'name',
        'from_address',
        'status',
        'total',
        'sent',
        'credits_deducted_count',
        'credit_balance_before',
        'credit_balance_after',
        'failed_count',
        'invalid_count',
        'batch_size',
        'scheduled_at',
        'scheduled_timezone',
        'last_started_at',
        'last_finished_at',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'sent' => 'integer',
            'credits_deducted_count' => 'integer',
            'credit_balance_before' => 'integer',
            'credit_balance_after' => 'integer',
            'failed_count' => 'integer',
            'invalid_count' => 'integer',
            'list_ids' => 'array',
            'batch_size' => 'integer',
            'scheduled_at' => 'datetime',
            'last_started_at' => 'datetime',
            'last_finished_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'client_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'template_id');
    }

    public function emailList(): BelongsTo
    {
        return $this->belongsTo(EmailList::class, 'list_id');
    }

    public function audienceListIds(): array
    {
        $ids = collect($this->list_ids ?? [])
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty() && $this->list_id) {
            $ids = collect([(int) $this->list_id]);
        }

        return $ids->all();
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(EmailLog::class, 'campaign_id');
    }

    public function logs(): HasMany
    {
        return $this->recipients();
    }

    protected function processedCount(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->sent + (int) $this->failed_count);
    }

    protected function remainingCount(): Attribute
    {
        return Attribute::get(function (): int {
            return max(0, (int) $this->total - ((int) $this->sent + (int) $this->failed_count));
        });
    }

    protected function progressPercentage(): Attribute
    {
        return Attribute::get(function (): int {
            if ($this->total <= 0) {
                return 0;
            }

            return (int) round((($this->sent + $this->failed_count) / $this->total) * 100);
        });
    }

    public function isActive(): bool
    {
        return in_array($this->status, [
            self::STATUS_QUEUED,
            self::STATUS_PROCESSING,
            self::STATUS_PAUSED,
        ], true);
    }

    public function canDelete(): bool
    {
        return ! in_array($this->status, [
            self::STATUS_QUEUED,
            self::STATUS_PROCESSING,
            self::STATUS_PAUSED,
        ], true);
    }

    public function canProcess(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_SCHEDULED,
            self::STATUS_QUEUED,
            self::STATUS_PROCESSING,
            self::STATUS_PAUSED,
        ], true);
    }
}
