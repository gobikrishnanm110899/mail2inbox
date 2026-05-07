<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EmailContact extends Model
{
    use HasFactory;

    protected $table = 'contacts';

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'extra_data',
        'status',
        'unsubscribed_at',
    ];

    protected function casts(): array
    {
        return [
            'extra_data' => 'array',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function isUnsubscribed(): bool
    {
        return $this->status === 'unsubscribed' || $this->unsubscribed_at !== null;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function emailLists(): BelongsToMany
    {
        return $this->belongsToMany(EmailList::class, 'contact_list', 'contact_id', 'list_id');
    }

    public function rowData(): array
    {
        return (array) ($this->extra_data ?? []);
    }

    public function rawRowData(): array
    {
        return [];
    }
}
