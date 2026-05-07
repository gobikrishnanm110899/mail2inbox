<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Import extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'uploaded_file_name',
        'stored_file_path',
        'total_count',
        'valid_count',
        'invalid_count',
        'last_imported_at',
    ];

    protected function casts(): array
    {
        return [
            'total_count' => 'integer',
            'valid_count' => 'integer',
            'invalid_count' => 'integer',
            'last_imported_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class, 'import_id');
    }
}
