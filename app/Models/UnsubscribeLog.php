<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnsubscribeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'template_id',
        'email',
        'status',
        'removed_lists_count',
        'unsubscribed_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'removed_lists_count' => 'integer',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'template_id');
    }
}
