<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class EmailTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'title',
        'subject',
        'body',
        'from_name',
        'from_address',
        'reply_to_name',
        'reply_to_address',
        'batch_size',
    ];

    protected function casts(): array
    {
        return [
            'batch_size' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'client_id');
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(EmailCampaign::class, 'template_id');
    }

    public function activeCampaigns(): HasMany
    {
        return $this->campaigns()->whereIn('status', [
            EmailCampaign::STATUS_QUEUED,
            EmailCampaign::STATUS_PROCESSING,
            EmailCampaign::STATUS_PAUSED,
        ]);
    }

    public function latestCampaign(): HasOne
    {
        return $this->hasOne(EmailCampaign::class, 'template_id')->latestOfMany();
    }

    protected function contentPreview(): Attribute
    {
        return Attribute::get(function (): string {
            $preview = trim(strip_tags((string) $this->body));

            return $preview !== ''
                ? Str::limit($preview, 72)
                : 'HTML draft';
        });
    }

    protected function senderSummary(): Attribute
    {
        return Attribute::get(function (): string {
            $name = trim((string) $this->from_name);
            $address = trim((string) $this->from_address);

            if ($name !== '' && $address !== '') {
                return $name.' <'.$address.'>';
            }

            if ($address !== '') {
                return $address;
            }

            if ($name !== '') {
                return $name;
            }

            return 'Workspace default sender';
        });
    }

    protected function replyToSummary(): Attribute
    {
        return Attribute::get(function (): string {
            $name = trim((string) $this->reply_to_name);
            $address = trim((string) $this->reply_to_address);

            if ($name !== '' && $address !== '') {
                return $name.' <'.$address.'>';
            }

            if ($address !== '') {
                return $address;
            }

            if ($name !== '') {
                return $name;
            }

            return 'No Reply-To override';
        });
    }

    protected function imageCount(): Attribute
    {
        return Attribute::get(function (): int {
            preg_match_all('/<img\b/i', (string) $this->body, $matches);

            return count($matches[0] ?? []);
        });
    }

    protected function linkCount(): Attribute
    {
        return Attribute::get(function (): int {
            preg_match_all('/<a\b/i', (string) $this->body, $matches);

            return count($matches[0] ?? []);
        });
    }

    protected function buttonCount(): Attribute
    {
        return Attribute::get(function (): int {
            preg_match_all('/data-template-button=["\']1["\']/i', (string) $this->body, $matches);

            return count($matches[0] ?? []);
        });
    }

    public function renderSubjectFor(?string $name, string $email): string
    {
        return $this->replaceTokens((string) $this->subject, $name, $email);
    }

    public function renderBodyFor(?string $name, string $email): string
    {
        $body = $this->replaceTokens((string) $this->body, $name, $email);

        return $this->ensureRenderedUnsubscribeBlock($body, $email);
    }

    public function hasActiveCampaigns(): bool
    {
        return $this->activeCampaigns()->exists();
    }

    protected function replaceTokens(string $content, ?string $name, string $email): string
    {
        $search = ['{{name}}', '{{email}}'];
        $replace = [trim((string) $name) !== '' ? trim((string) $name) : 'Subscriber', trim($email)];

        if (str_contains($content, '{{unsubscribe_url}}')) {
            $search[] = '{{unsubscribe_url}}';
            $replace[] = $this->client_id ? $this->unsubscribeUrlFor($email) : '';
        }

        return str_replace($search, $replace, $content);
    }

    protected function ensureRenderedUnsubscribeBlock(string $body, string $email): string
    {
        if (! $this->client_id) {
            return $body;
        }

        if (str_contains($body, 'data-eamil-unsubscribe="true"') || str_contains($body, '{{unsubscribe_url}}')) {
            return str_replace('{{unsubscribe_url}}', $this->unsubscribeUrlFor($email), $body);
        }

        return rtrim($body).$this->unsubscribeBlockHtml($this->unsubscribeUrlFor($email));
    }

    public static function ensureUnsubscribePlaceholder(string $body): string
    {
        if (str_contains($body, 'data-eamil-unsubscribe="true"') || str_contains($body, '{{unsubscribe_url}}')) {
            return $body;
        }

        return rtrim($body).static::unsubscribeBlockHtml('{{unsubscribe_url}}');
    }

    protected function unsubscribeUrlFor(string $email): string
    {
        $payload = [
            'company_id' => $this->client_id,
            'template_id' => $this->id,
            'email' => strtolower(trim($email)),
        ];

        $encrypted = Crypt::encryptString(json_encode($payload));
        $token = rtrim(strtr(base64_encode($encrypted), '+/', '-_'), '=');

        return route('unsubscribe', ['token' => $token]);
    }

    protected static function unsubscribeBlockHtml(string $url): string
    {
        return '<div data-eamil-unsubscribe="true" style="margin-top:32px;padding-top:16px;border-top:1px solid #e5e7eb;text-align:center;color:#64748b;font-size:12px;line-height:1.6;">'
            .'You are receiving this email because you subscribed to this sender. '
            .'<a href="'.$url.'" style="color:#2563eb;text-decoration:underline;">Unsubscribe</a>'
            .'</div>';
    }
}
