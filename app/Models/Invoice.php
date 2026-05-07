<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'client_id',
        'user_id',
        'invoice_number',
        'customer_name',
        'customer_email',
        'amount',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'status',
        'billing_month',
        'period_start',
        'period_end',
        'sent_emails',
        'plan_name',
        'plan_price',
        'unit_rate',
        'due_date',
        'paid_at',
        'emailed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'plan_price' => 'decimal:2',
            'unit_rate' => 'decimal:2',
            'billing_month' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'sent_emails' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'client_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    protected function formattedAmount(): Attribute
    {
        return Attribute::get(fn () => 'Rs '.number_format((float) $this->amount_due, 2));
    }

    protected function formattedSubtotal(): Attribute
    {
        return Attribute::get(fn () => 'Rs '.number_format((float) ($this->subtotal ?: $this->amount_due), 2));
    }

    protected function formattedTaxAmount(): Attribute
    {
        return Attribute::get(fn () => 'Rs '.number_format((float) $this->tax_amount, 2));
    }

    protected function formattedUnitRate(): Attribute
    {
        return Attribute::get(fn () => 'Rs '.number_format((float) $this->unit_rate, 2));
    }

    protected function billingLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->billing_month) {
                return $this->billing_month->format('F Y');
            }

            if ($this->period_start && $this->period_end) {
                return $this->period_start->format('d M Y').' - '.$this->period_end->format('d M Y');
            }

            return 'Manual invoice';
        });
    }

    protected function amountDue(): Attribute
    {
        return Attribute::get(fn (): float => (float) ($this->total_amount ?: $this->amount));
    }
}
