<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'email_limit',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'email_limit' => 'integer',
        ];
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    protected function formattedPrice(): Attribute
    {
        return Attribute::get(fn () => '$'.number_format((float) $this->price, 2));
    }
}
