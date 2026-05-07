<?php

namespace App\Livewire;

use App\Models\EmailContact;
use App\Models\UnsubscribeLog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.guest')]
#[Title('Unsubscribe | Eamil')]
class Unsubscribe extends Component
{
    public string $message = 'Processing unsubscribe request...';

    public bool $successful = false;

    public function mount(string $token): void
    {
        try {
            $payload = $this->decodeToken($token);
            $companyId = (int) ($payload['company_id'] ?? 0);
            $templateId = isset($payload['template_id']) ? (int) $payload['template_id'] : null;
            $email = $this->normalizeEmail($payload['email'] ?? null);

            if ($companyId < 1 || $email === '') {
                throw new \RuntimeException('Invalid unsubscribe token.');
            }

            $removedListsCount = 0;

            DB::transaction(function () use ($companyId, $templateId, $email, &$removedListsCount): void {
                $contacts = EmailContact::query()
                    ->where('company_id', $companyId)
                    ->whereRaw("LOWER(TRIM(email)) = ?", [$email])
                    ->with('emailLists:id')
                    ->get();

                foreach ($contacts as $contact) {
                    $removedListsCount += $contact->emailLists->count();
                    $contact->emailLists()->detach();
                    $contact->update([
                        'status' => 'unsubscribed',
                        'unsubscribed_at' => now(),
                    ]);
                }

                UnsubscribeLog::query()->updateOrCreate([
                    'company_id' => $companyId,
                    'email' => $email,
                ], [
                    'template_id' => $templateId,
                    'status' => 'unsubscribed',
                    'removed_lists_count' => $removedListsCount,
                    'unsubscribed_at' => now(),
                    'ip_address' => request()->ip(),
                    'user_agent' => (string) request()->userAgent(),
                ]);
            });

            $this->successful = true;
            $this->message = 'You are unsubscribed successfully.';
        } catch (Throwable $exception) {
            report($exception);
            $this->successful = false;
            $this->message = 'Invalid or expired unsubscribe link.';
        }
    }

    public function render(): View
    {
        return view('livewire.unsubscribe');
    }

    protected function decodeToken(string $token): array
    {
        $token .= str_repeat('=', (4 - strlen($token) % 4) % 4);
        $decoded = base64_decode(strtr($token, '-_', '+/'), true);

        if ($decoded === false) {
            return [];
        }

        $json = Crypt::decryptString($decoded);
        $payload = json_decode($json, true);

        return is_array($payload) ? $payload : [];
    }

    protected function normalizeEmail(mixed $email): string
    {
        return strtolower(trim((string) $email));
    }
}
