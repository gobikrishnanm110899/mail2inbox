<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use App\Models\UnsubscribeLog;
use App\Services\ContactRowEditingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait InteractsWithContactDisplayRows
{
    protected function storedContacts(): Collection
    {
        return EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->where(function (Builder $query): void {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'unsubscribed');
            })
            ->select(['id', 'name', 'email', 'extra_data'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
    }

    protected function contactColumns(?Collection $contacts = null): array
    {
        if ($contacts === null) {
            return (array) ($this->contactSheetMetadata()['columns'] ?? [
                ['key' => 'name', 'label' => 'Names'],
                ['key' => 'email', 'label' => 'Email'],
            ]);
        }

        $keys = $contacts
            ->flatMap(fn (EmailContact $contact): array => array_keys((array) ($contact->extra_data ?? [])))
            ->filter(fn (string $key): bool => $key !== '' && ! in_array($key, ['name', 'email'], true))
            ->unique()
            ->sort(fn (string $left, string $right): int => strnatcasecmp($left, $right))
            ->values()
            ->all();

        return array_merge([
            ['key' => 'name', 'label' => 'Names'],
            ['key' => 'email', 'label' => 'Email'],
        ], array_map(fn (string $key): array => [
            'key' => $key,
            'label' => Str::headline($key),
        ], $keys));
    }

    protected function mergeContactsForDisplay(Collection $contacts, array $columns, int $totalLists): Collection
    {
        return $contacts
            ->groupBy(function (EmailContact $contact): string {
                $normalizedEmail = $this->normalizedEmail($contact->email);

                return $normalizedEmail !== '' ? 'email:'.$normalizedEmail : 'contact:'.$contact->id;
            })
            ->map(function (Collection $group) use ($columns, $totalLists): EmailContact {
                $group = $group->sortBy('id')->values();
                /** @var EmailContact|null $primary */
                $primary = $group->first();
                if (! $primary) {
                    abort(404);
                }

                $row = [];
                foreach ($columns as $column) {
                    $row[$column['key']] = $this->mergedRowValue($group, $column['key']);
                }

                $mergedLists = $group
                    ->flatMap(fn (EmailContact $contact) => $contact->emailLists)
                    ->unique('id')
                    ->sortBy('name')
                    ->values();
                $extraData = $row;
                unset($extraData['name'], $extraData['email']);
                $listsCount = $mergedLists->count();

                $primary->name = $row['name'] !== '' ? $row['name'] : null;
                $primary->email = $row['email'] !== '' ? $row['email'] : null;
                $primary->extra_data = $extraData;
                $primary->setRelation('emailLists', $mergedLists);
                $primary->setAttribute('lists_count', $listsCount);
                $primary->setAttribute('coverage_percent', $totalLists > 0
                    ? (int) round(($listsCount / $totalLists) * 100)
                    : 0);

                return $primary;
            })
            ->values();
    }

    protected function mergedRowValue(Collection $contacts, string $key): string
    {
        if ($key === 'email') {
            $emails = $contacts
                ->map(fn (EmailContact $contact): string => $this->normalizedEmail($contact->email))
                ->filter(fn (string $value): bool => $value !== '')
                ->unique()
                ->values();

            return (string) ($emails->first() ?? '');
        }

        if ($key === 'name') {
            return (string) ($this->mergeTextValues(...$contacts->pluck('name')->all()) ?? '');
        }

        return (string) ($this->mergeTextValues(...$contacts->map(fn (EmailContact $contact): ?string => data_get($contact->extra_data ?? [], $key))->all()) ?? '');
    }

    protected function mergedContactExtraData(Collection $contacts): array
    {
        return $this->mergeExtraDataPayloads(...$contacts->map(fn (EmailContact $contact): array => (array) ($contact->extra_data ?? []))->all());
    }

    protected function syncEditingRows(?Collection $contacts = null, ?array $columns = null): void
    {
        $this->syncContactEditingRows($contacts, $columns);
    }

    public function saveEditingRows(): void
    {
        if ($this->mode !== 'edit') {
            return;
        }

        $columns = $this->contactColumns();
        $rowKeys = collect($this->editingRows)
            ->filter(fn ($row, $rowKey): bool => ctype_digit((string) $rowKey))
            ->filter(fn ($row): bool => is_array($row) && $this->editingRowHasData($this->normalizeEditingRow($row, $columns), $columns))
            ->keys()
            ->map(fn ($rowKey): int => (int) $rowKey)
            ->values();

        if ($rowKeys->isEmpty()) {
            $this->addError('editingRows', 'No contact rows are available to save.');

            return;
        }

        foreach ($rowKeys as $contactId) {
            $this->saveEditingRow($contactId);
        }

        $this->resetValidation('editingRows');
        session()->flash('success', $rowKeys->count() === 1 ? 'Contact row saved.' : sprintf('%d contact rows saved.', $rowKeys->count()));
    }

    public function saveExistingRow(int $contactId): void
    {
        if ($this->mode !== 'edit') {
            return;
        }

        if (! isset($this->editingRows[$contactId]) || ! is_array($this->editingRows[$contactId])) {
            $this->addError('editingRows', 'This row is not available to save.');

            return;
        }

        $this->saveEditingRow($contactId);
        $this->resetValidation('editingRows');
        session()->flash('success', 'Contact row saved.');
    }

    protected function saveEditingRow(int $contactId): void
    {
        $client = $this->clientProfile();
        $payload = $this->editingRowPayload($contactId);
        $resolvedContactId = app(ContactRowEditingService::class)->save($client, $payload, $contactId);

        $this->syncSelectedContactIds();
        $this->syncInvalidReadyContactState($contactId, $resolvedContactId);
    }

    protected function collapseDuplicateEmailContacts(): void
    {
        $clientId = $this->clientProfile()->id;
        $duplicateGroups = EmailContact::query()
            ->where('company_id', $clientId)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->with([
                'emailLists' => fn ($query) => $query
                    ->where('company_id', $clientId)
                    ->orderBy('name'),
            ])
            ->orderBy('id')
            ->get()
            ->groupBy(fn (EmailContact $contact): string => $this->normalizedEmail($contact->email))
            ->filter(fn (Collection $group): bool => $group->count() > 1);

        foreach ($duplicateGroups as $group) {
            $sortedGroup = $group->sortBy('id')->values();
            /** @var EmailContact|null $primary */
            $primary = $sortedGroup->first();
            if (! $primary) {
                continue;
            }

            $listIds = $sortedGroup
                ->flatMap(fn (EmailContact $contact) => $contact->emailLists->pluck('id'))
                ->unique()
                ->values()
                ->all();
            $mergedExtraData = $this->mergedContactExtraData($sortedGroup);
            $mergedName = $this->mergeTextValues(...$sortedGroup->pluck('name')->all());
            $normalizedEmail = $this->normalizedEmail($primary->email);

            DB::transaction(function () use ($primary, $sortedGroup, $listIds, $mergedExtraData, $mergedName, $normalizedEmail): void {
                $primary = EmailContact::query()->findOrFail($primary->id);
                $primary->update([
                    'name' => $mergedName,
                    'email' => $normalizedEmail !== '' ? $normalizedEmail : null,
                    'extra_data' => $mergedExtraData,
                ]);
                $primary->emailLists()->syncWithoutDetaching($listIds);

                foreach ($sortedGroup->slice(1) as $duplicate) {
                    $duplicateRecord = EmailContact::query()->find($duplicate->id);
                    if ($duplicateRecord) {
                        $duplicateRecord->delete();
                    }
                }
            });
        }
    }

    protected function editableContactGroup(EmailContact $contact): Collection
    {
        $clientId = $this->clientProfile()->id;
        $normalizedEmail = $this->normalizedEmail($contact->email);
        $query = EmailContact::query()
            ->where('company_id', $clientId)
            ->with([
                'emailLists' => fn ($relationQuery) => $relationQuery
                    ->where('company_id', $clientId)
                    ->orderBy('name'),
            ])
            ->orderBy('id');

        if ($normalizedEmail === '') {
            return $query->whereKey($contact->id)->get();
        }

        return $query
            ->whereRaw($this->normalizedEmailSqlExpression('email').' = ?', [$normalizedEmail])
            ->get();
    }

    protected function isUnsubscribedEmail(int $companyId, string $email): bool
    {
        return UnsubscribeLog::query()
            ->where('company_id', $companyId)
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($email))])
            ->exists();
    }

    protected function contactHasValidEmail(int $contactId): bool
    {
        $contact = EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->find($contactId);

        return $contact instanceof EmailContact
            && $this->hasValidEmail($contact->email);
    }

    protected function filterContacts(Collection $contacts, string $search, string $listFilter, array $columns): Collection
    {
        $search = strtolower(trim($search));
        $listId = is_numeric($listFilter) ? (int) $listFilter : null;

        return $contacts
            ->filter(function (EmailContact $contact) use ($search, $listId, $columns): bool {
                if ($listId && ! $contact->emailLists->contains('id', $listId)) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $rowValues = array_values($this->contactRow($contact, $columns));
                $haystack = strtolower(implode(' ', array_filter([
                    ...$rowValues,
                    $contact->emailLists->pluck('name')->implode(' '),
                ])));

                return str_contains($haystack, $search);
            })
            ->values();
    }

    protected function filteredDisplayContacts(): Collection
    {
        $storedContacts = $this->storedContacts();
        $columns = $this->contactColumns($storedContacts);
        $allContacts = $this->mergeContactsForDisplay($storedContacts, $columns, $this->clientProfile()->emailLists()->count());

        return $this->filterContacts($allContacts, trim($this->search), $this->listFilter, $columns);
    }


    protected function selectedContactCount(): int
    {
        return count($this->validSelectedContactIds($this->selectedContactIds));
    }

    protected function syncSelectedContactIds(): void
    {
        $this->selectedContactIds = $this->validSelectedContactIds($this->selectedContactIds);
    }

    protected function ownedContactIds(array $contactIds): array
    {
        $cleanIds = collect($contactIds)
            ->map(fn ($contactId): int => (int) $contactId)
            ->filter(fn (int $contactId): bool => $contactId > 0)
            ->unique()
            ->values();

        if ($cleanIds->isEmpty()) {
            return [];
        }

        return EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->whereIn('id', $cleanIds->all())
            ->pluck('id')
            ->map(fn ($contactId): int => (int) $contactId)
            ->values()
            ->all();
    }

    protected function syncInvalidReadyContactState(int $originalContactId, int $resolvedContactId): void
    {
        if (! $this->contactListShowsInvalidData()) {
            return;
        }

        $readyIds = collect($this->ownedContactIds($this->invalidReadyContactIds))
            ->reject(fn (int $storedContactId): bool => in_array($storedContactId, [$originalContactId, $resolvedContactId], true));

        if ($this->contactHasValidEmail($resolvedContactId)) {
            $readyIds->push($resolvedContactId);
        }

        $this->invalidReadyContactIds = $readyIds
            ->unique()
            ->values()
            ->all();
    }

    protected function validSelectedContactIds(array $contactIds): array
    {
        return $this->ownedContactIds($contactIds);
    }
}
