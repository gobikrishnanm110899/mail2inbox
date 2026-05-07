<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

class EmailList extends Model
{
    use HasFactory;

    protected $table = 'lists';

    protected $fillable = [
        'company_id',
        'name',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function company(): BelongsTo
    {
        return $this->client();
    }

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(EmailContact::class, 'contact_list', 'list_id', 'contact_id');
    }

    public function campaigns()
    {
        return $this->hasMany(EmailCampaign::class, 'list_id');
    }

    public function latestCampaign()
    {
        return $this->hasOne(EmailCampaign::class, 'list_id')->latestOfMany();
    }

    protected function columnCount(): Attribute
    {
        return Attribute::get(fn (): int => count($this->columns()));
    }

    public function columns(): array
    {
        return Cache::remember(
            sprintf('email-list:%d:columns', $this->id),
            now()->addMinutes(5),
            function (): array {
                $keys = [];

                foreach ($this->contacts()
                    ->where('contacts.company_id', $this->company_id)
                    ->select(['contacts.id', 'contacts.extra_data'])
                    ->orderBy('contacts.id')
                    ->cursor() as $contact) {
                    foreach ((array) ($contact->extra_data ?? []) as $key => $value) {
                        $keys[$key] = true;
                    }
                }

                $extraKeys = array_keys($keys);
                sort($extraKeys, SORT_NATURAL | SORT_FLAG_CASE);

                return array_merge([
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'email', 'label' => 'Email'],
                ], array_map(fn (string $key): array => ['key' => $key, 'label' => $this->labelFromKey($key)], $extraKeys));
            }
        );
    }

    public function hasCampaignHistory(): bool
    {
        return $this->campaigns()->exists();
    }

    protected function labelFromKey(string $key): string
    {
        $label = str_replace(['_', '-'], ' ', trim($key));
        return $label !== '' ? ucwords($label) : 'Column';
    }
}
