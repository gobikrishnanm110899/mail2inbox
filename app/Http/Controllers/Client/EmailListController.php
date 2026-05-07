<?php

namespace App\Http\Controllers\Client;

use App\Models\Client;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Services\ImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailListController
{
    public function destroy(EmailList $list, ImportService $importService): RedirectResponse
    {
        $client = Client::activeCompanyFromSession();
        abort_unless($list->company_id === $client->id, 404);

        $deletedName = trim((string) $list->name);

        $importService->deleteList($list);

        return redirect()
            ->route('client.lists')
            ->with(
                'success',
                $deletedName !== ''
                    ? sprintf('The list "%s" was deleted. Contacts were kept in the account.', $deletedName)
                    : 'The list was deleted. Contacts were kept in the account.'
            );
    }

    public function removeMember(EmailList $list, EmailContact $contact, ImportService $importService): RedirectResponse
    {
        $client = Client::activeCompanyFromSession();
        abort_unless($list->company_id === $client->id, 404);
        abort_unless($contact->company_id === $client->id, 404);
        abort_unless(
            $list->contacts()
                ->where('contacts.company_id', $client->id)
                ->where('contacts.id', $contact->id)
                ->exists(),
            404
        );

        $removedLabel = trim((string) ($contact->name ?: $contact->email ?: 'Contact'));

        $importService->removeContactFromList($list, $contact);

        $redirectUrl = request()->headers->get('referer');
        if (! is_string($redirectUrl) || trim($redirectUrl) === '') {
            $redirectUrl = route('client.lists.workspace', ['list' => $list->id, 'mode' => 'view']);
        }

        return redirect()
            ->to($redirectUrl)
            ->with(
                'success',
                sprintf('%s was removed from this list. The contact still exists in the account.', $removedLabel)
            );
    }

    public function saveMembers(Request $request, EmailList $list): RedirectResponse
    {
        $client = Client::activeCompanyFromSession();
        abort_unless($list->company_id === $client->id, 404);

        $rows = collect((array) $request->input('rows', []))
            ->filter(fn ($row, $contactId): bool => is_numeric($contactId) && is_array($row));
        $singleContactId = (int) $request->input('save_contact_id', 0);

        if ($singleContactId > 0) {
            $rows = $rows->only([(string) $singleContactId, $singleContactId]);
        }

        if ($rows->isEmpty()) {
            return redirect()
                ->back()
                ->with('error', 'No list rows were available to save.');
        }

        $savedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($rows, $client, $list, &$savedCount, &$skippedCount): void {
            foreach ($rows as $contactId => $row) {
                $contactId = (int) $contactId;
                $email = $this->normalizedEmail((string) ($row['email'] ?? ''));

                if ($contactId < 1 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skippedCount++;

                    continue;
                }

                $contact = EmailContact::query()
                    ->where('company_id', $client->id)
                    ->whereHas('emailLists', fn ($query) => $query
                        ->where('lists.company_id', $client->id)
                        ->where('lists.id', $list->id))
                    ->find($contactId);

                if (! $contact) {
                    $skippedCount++;

                    continue;
                }

                $extraData = collect($row)
                    ->reject(fn ($value, $key): bool => in_array((string) $key, ['name', 'email'], true))
                    ->mapWithKeys(fn ($value, $key): array => [(string) $key => trim((string) $value)])
                    ->all();

                $contact->update([
                    'name' => ($name = trim((string) ($row['name'] ?? ''))) !== '' ? $name : null,
                    'email' => $email,
                    'extra_data' => $extraData,
                ]);
                $contact->emailLists()->syncWithoutDetaching([(int) $list->id]);
                $savedCount++;
            }
        });

        if ($savedCount < 1) {
            return redirect()
                ->back()
                ->with('error', 'Enter a valid email address before saving.');
        }

        $message = $savedCount === 1 ? 'List row saved.' : sprintf('%d list rows saved.', $savedCount);
        if ($skippedCount > 0) {
            $message .= sprintf(' %d row(s) were skipped.', $skippedCount);
        }

        return redirect()
            ->route('client.lists.workspace', ['list' => $list->id, 'mode' => 'edit'])
            ->with('success', $message);
    }

    private function normalizedEmail(string $email): string
    {
        return strtolower(preg_replace('/\s+/', '', trim($email)) ?? '');
    }
}
