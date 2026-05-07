<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BrandFromEmail extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $table = 'brand_from_emails';

    public function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'email_verified_at' => 'datetime',
            'verification_sent_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Check if this email has been verified.
     */
    public function getIsVerifiedAttribute(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Generate a new verification token and save it.
     */
    public function generateVerificationToken(): string
    {
        $token = Str::random(64);

        $this->update([
            'verification_token' => $token,
            'verification_sent_at' => now(),
        ]);

        return $token;
    }
}
