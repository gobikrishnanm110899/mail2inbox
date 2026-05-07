<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait ManagesContactListSelection
{
    protected function selectedContactsSharedListIds(array $contactIds): array
    {
        $contactIds = $this->validSelectedContactIds($contactIds);
        if ($contactIds === []) {
            return [];
        }

        return $this->clientProfile()->emailLists()
            ->select('lists.id')
            ->join('contact_list', 'lists.id', '=', 'contact_list.list_id')
            ->whereIn('contact_list.contact_id', $contactIds)
            ->groupBy('lists.id', 'lists.name')
            ->havingRaw('COUNT(DISTINCT contact_list.contact_id) = ?', [count($contactIds)])
            ->orderBy('lists.name')
            ->pluck('lists.id')
            ->map(fn ($listId): int => (int) $listId)
            ->values()
            ->all();
    }

    protected function createListAssignmentMessage(int $contactCount, int $existingListCount, ?string $createdListName): string
    {
        $selectedContactsLabel = $contactCount === 1 ? 'the selected contact' : 'the selected contacts';
        $messages = [];

        if ($existingListCount > 0) {
            $messages[] = sprintf(
                'Added %s to %d existing list%s.',
                $selectedContactsLabel,
                $existingListCount,
                $existingListCount === 1 ? '' : 's'
            );
        }

        if ($createdListName !== null) {
            $messages[] = sprintf(
                'Created "%s" and added %s to it.',
                $createdListName,
                $selectedContactsLabel
            );
        }

        return implode(' ', $messages);
    }

    protected function defaultUploadListName(): string
    {
        $fileName = $this->upload?->getClientOriginalName();
        $baseName = trim((string) pathinfo((string) $fileName, PATHINFO_FILENAME));

        if ($baseName === '') {
            $baseName = 'Uploaded contacts';
        }

        $candidate = Str::limit($baseName, 100, '');
        $existingNames = $this->clientProfile()->emailLists()
            ->where('name', 'like', $candidate.'%')
            ->pluck('name')
            ->map(fn ($name): string => strtolower(trim((string) $name)))
            ->all();

        if (! in_array(strtolower($candidate), $existingNames, true)) {
            return $candidate;
        }

        for ($index = 2; $index < 1000; $index++) {
            $suffix = ' '.$index;
            $name = Str::limit($candidate, 120 - strlen($suffix), '').$suffix;

            if (! in_array(strtolower($name), $existingNames, true)) {
                return $name;
            }
        }

        return Str::limit($candidate, 100, '').' '.now()->format('Ymd His');
    }

    protected function normalizedSelectedListIds(array $listIds): array
    {
        $cleanIds = collect($listIds)
            ->map(fn ($listId): int => (int) $listId)
            ->filter(fn (int $listId): bool => $listId > 0)
            ->unique()
            ->values();

        if ($cleanIds->isEmpty()) {
            return [];
        }

        return $this->clientProfile()->emailLists()
            ->whereIn('id', $cleanIds->all())
            ->orderBy('name')
            ->pluck('id')
            ->map(fn ($listId): int => (int) $listId)
            ->values()
            ->all();
    }

    protected function syncEditModalListSelection(int $contactId): void
    {
        $listIds = $this->normalizedSelectedListIds($this->selectedListIds);
        $contact = EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->find($contactId);

        if (! $contact) {
            $this->selectedListIds = $listIds;

            return;
        }

        $contact->emailLists()->sync($listIds);
        $this->selectedListIds = $listIds;
    }

    protected function syncListsToContacts(array $contactIds, array $listIds, bool $replace = false): void
    {
        $contactIds = collect($contactIds)
            ->map(fn ($contactId): int => (int) $contactId)
            ->filter(fn (int $contactId): bool => $contactId > 0)
            ->unique()
            ->values()
            ->all();
        $listIds = $this->normalizedSelectedListIds($listIds);

        if ($contactIds === []) {
            $this->selectedListIds = $listIds;

            return;
        }

        EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->whereIn('id', $contactIds)
            ->where(function (Builder $query): void {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'unsubscribed');
            })
            ->get()
            ->each(function (EmailContact $contact) use ($listIds, $replace): void {
                if ($replace) {
                    $contact->emailLists()->sync($listIds);

                    return;
                }

                if ($listIds !== []) {
                    $contact->emailLists()->syncWithoutDetaching($listIds);
                }
            });

        $this->selectedListIds = $listIds;
    }

    protected function deleteStoredContacts(array $contactIds): void
    {
        $cleanIds = collect($contactIds)
            ->map(fn ($contactId): int => (int) $contactId)
            ->filter(fn (int $contactId): bool => $contactId > 0)
            ->unique()
            ->values()
            ->all();

        if ($cleanIds === []) {
            return;
        }

        DB::transaction(function () use ($cleanIds): void {
            $contacts = EmailContact::query()
                ->where('company_id', $this->clientProfile()->id)
                ->whereIn('id', $cleanIds)
                ->get();

            foreach ($contacts as $storedContact) {
                $storedContact->emailLists()->detach();
                $storedContact->delete();
            }
        });

        $this->forgetContactSheetMetadataCache();
    }

}
