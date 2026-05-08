<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

trait InteractsWithContactSheet
{
    public function updatedSelectedContactSheetRowIds(): void
    {
        $selectableRowKeys = $this->contactSheetSelectableRowKeys();

        $this->selectedContactSheetRowIds = collect($this->selectedContactSheetRowIds)
            ->map(fn ($rowKey): string => (string) $rowKey)
            ->filter(fn (string $rowKey): bool => in_array($rowKey, $selectableRowKeys, true))
            ->unique()
            ->values()
            ->all();
    }

    public function updatedContactSheetRows($value, string $key): void
    {
        $segments = explode('.', $key, 2);
        $rowKey = (string) ($segments[0] ?? '');
        $columnKey = (string) ($segments[1] ?? '');
        if ($rowKey === '' || ! array_key_exists($rowKey, $this->contactSheetRows)) {
            return;
        }

        if ($columnKey !== '') {
            $this->contactSheetDraftRows[$rowKey] ??= [];
            $this->contactSheetDraftRows[$rowKey][$columnKey] = trim((string) $value);
        }

        if ($columnKey !== ''
            && ! in_array($columnKey, ['name', 'email'], true)
            && is_string($value)
            && strtolower(trim($value)) === 'null') {
            $this->contactSheetRows[$rowKey][$columnKey] = '';
        }

        if ($this->showContactModal) {
            $this->persistContactSheetRow($rowKey);

            return;
        }

        if (! $this->showCreatePage) {
            return;
        }

        $this->ensureTrailingContactSheetRow();
    }

    public function createContactSheetList(): void
    {
        $client = $this->clientProfile();
        $validated = $this->validate([
            'contactSheetListName' => [
                'required',
                'string',
                'max:120',
                Rule::unique('lists', 'name')->where(fn ($query) => $query->where('company_id', $client->id)),
            ],
        ]);

        $list = app(ImportService::class)->createEmptyList($client, trim((string) $validated['contactSheetListName']));
        $this->selectedListIds = $this->normalizedSelectedListIds(array_merge($this->selectedListIds, [(int) $list->id]));
        $this->contactSheetListName = '';
        $this->resetValidation('contactSheetListName');

        if ($this->showContactModal && $this->contactModalMode === 'edit') {
            $rowKey = array_key_first($this->contactSheetRows);
            $contactId = $rowKey !== null ? (int) ($this->contactSheetRows[$rowKey]['contact_id'] ?? 0) : 0;

            if ($contactId > 0) {
                $this->syncEditModalListSelection($contactId);
            }
        }
    }

    public function toggleAllContactSheetRows(): void
    {
        $selectableRowKeys = $this->contactSheetSelectableRowKeys();
        if ($selectableRowKeys === []) {
            return;
        }

        $selectedRowKeys = collect($this->selectedContactSheetRowIds)
            ->map(fn ($rowKey): string => (string) $rowKey)
            ->unique()
            ->values();

        $allSelected = collect($selectableRowKeys)->every(
            fn (string $rowKey): bool => $selectedRowKeys->contains($rowKey)
        );

        $this->selectedContactSheetRowIds = $allSelected
            ? $selectedRowKeys
                ->reject(fn (string $rowKey): bool => in_array($rowKey, $selectableRowKeys, true))
                ->values()
                ->all()
            : $selectedRowKeys
                ->merge($selectableRowKeys)
                ->unique()
                ->values()
                ->all();
    }

    public function addContactSheetRow(): void
    {
        $columns = $this->resolvedContactSheetColumns();
        $this->contactSheetRows[$this->nextContactSheetRowKey()] = $this->makeBlankContactSheetRow($columns);
    }

    public function deleteContactSheetRow(string $rowKey): void
    {
        if (! isset($this->contactSheetRows[$rowKey]) || ! is_array($this->contactSheetRows[$rowKey])) {
            return;
        }

        $contactId = (int) ($this->contactSheetRows[$rowKey]['contact_id'] ?? 0);
        unset($this->contactSheetRows[$rowKey]);

        if ($contactId > 0) {
            $this->deleteStoredContacts([$contactId]);
            $this->syncEditingRows();
            $this->syncSelectedContactIds();
            session()->flash('success', '1 contact row was deleted.');
        }

        $this->selectedContactSheetRowIds = collect($this->selectedContactSheetRowIds)
            ->reject(fn ($selectedRowKey): bool => (string) $selectedRowKey === $rowKey)
            ->values()
            ->all();

        if ($this->shouldMaintainTrailingContactSheetRow()) {
            $this->ensureTrailingContactSheetRow();
        }
    }

    public function moveContactSheetRow(string $rowKey, int $position): void
    {
        $filledRows = $this->contactSheetFilledRows();
        if (! array_key_exists($rowKey, $filledRows)) {
            return;
        }

        $entryKeys = array_keys($filledRows);
        $currentIndex = array_search($rowKey, $entryKeys, true);
        if ($currentIndex === false) {
            return;
        }

        $targetIndex = max(0, min(count($filledRows) - 1, $position - 1));
        if ($targetIndex === $currentIndex) {
            return;
        }

        $entries = [];
        foreach ($filledRows as $filledRowKey => $filledRow) {
            $entries[] = ['key' => $filledRowKey, 'value' => $filledRow];
        }

        $movingEntry = array_splice($entries, $currentIndex, 1);
        array_splice($entries, $targetIndex, 0, $movingEntry);

        $this->contactSheetRows = [];
        foreach ($entries as $entry) {
            $this->contactSheetRows[$entry['key']] = $entry['value'];
        }

        if ($this->shouldMaintainTrailingContactSheetRow()) {
            $this->ensureTrailingContactSheetRow();
        }
        $this->updatedSelectedContactSheetRowIds();
    }

    public function moveContactSheetColumn(string $columnKey, int $position): void
    {
        $columns = array_values($this->resolvedContactSheetColumns());
        $columnKeys = array_map(fn (array $column): string => (string) ($column['key'] ?? ''), $columns);
        $currentIndex = array_search($columnKey, $columnKeys, true);
        if ($currentIndex === false) {
            return;
        }

        $targetIndex = max(0, min(count($columns) - 1, $position - 1));
        if ($targetIndex === $currentIndex) {
            return;
        }

        $movingColumn = array_splice($columns, $currentIndex, 1);
        array_splice($columns, $targetIndex, 0, $movingColumn);
        $this->contactSheetColumns = array_values($columns);

        foreach (array_keys($this->contactSheetRows) as $rowKey) {
            $existingRow = is_array($this->contactSheetRows[$rowKey]) ? $this->contactSheetRows[$rowKey] : [];
            $reorderedRow = ['contact_id' => $existingRow['contact_id'] ?? null];

            foreach ($this->contactSheetColumns as $column) {
                $reorderedRow[$column['key']] = (string) ($existingRow[$column['key']] ?? '');
            }

            $this->contactSheetRows[$rowKey] = $reorderedRow;
        }
    }

    public function deleteSelectedContactSheetRows(): void
    {
        $selectedRowKeys = collect($this->selectedContactSheetRowIds)
            ->map(fn ($rowKey): string => (string) $rowKey)
            ->unique()
            ->values();

        if ($selectedRowKeys->isEmpty()) {
            return;
        }

        $storedContactIds = [];

        foreach ($selectedRowKeys as $rowKey) {
            $row = $this->contactSheetRows[$rowKey] ?? null;
            if (! is_array($row)) {
                continue;
            }

            $contactId = (int) ($row['contact_id'] ?? 0);
            if ($contactId > 0) {
                $storedContactIds[] = $contactId;
            }

            unset($this->contactSheetRows[$rowKey]);
        }

        if ($storedContactIds !== []) {
            $this->deleteStoredContacts($storedContactIds);
            $this->syncEditingRows();
            $this->syncSelectedContactIds();
            session()->flash('success', count($storedContactIds) === 1
                ? '1 contact row was deleted.'
                : sprintf('%d contact rows were deleted.', count($storedContactIds)));
        }

        $this->selectedContactSheetRowIds = [];
        if ($this->shouldMaintainTrailingContactSheetRow()) {
            $this->ensureTrailingContactSheetRow();
        }
    }

    public function addContactSheetColumn(): void
    {
        $rawColumn = trim($this->newContactSheetColumn);
        if ($rawColumn === '') {
            $this->addError('newContactSheetColumn', 'Enter a column name before adding it.');

            return;
        }

        $columnKey = trim(Str::snake(Str::ascii($rawColumn)), '_');
        if ($columnKey === '' || in_array($columnKey, ['name', 'email'], true)) {
            $this->addError('newContactSheetColumn', 'Choose a column name other than name or email.');

            return;
        }

        $columns = $this->resolvedContactSheetColumns();
        if (collect($columns)->contains(fn (array $column): bool => $column['key'] === $columnKey)) {
            $this->addError('newContactSheetColumn', 'That column already exists.');

            return;
        }

        $columns[] = [
            'key' => $columnKey,
            'label' => Str::headline($columnKey),
        ];
        $this->contactSheetColumns = $columns;

        foreach (array_keys($this->contactSheetRows) as $rowKey) {
            $this->contactSheetRows[$rowKey][$columnKey] = (string) ($this->contactSheetRows[$rowKey][$columnKey] ?? '');
        }

        $this->newContactSheetColumn = '';
        $this->resetValidation('newContactSheetColumn');
    }

    public function removeContactSheetColumn(string $columnKey): void
    {
        if (in_array($columnKey, ['name', 'email'], true)) {
            return;
        }

        $clientId = $this->clientProfile()->id;

        DB::transaction(function () use ($clientId, $columnKey): void {
            EmailContact::query()
                ->where('company_id', $clientId)
                ->select(['id', 'extra_data'])
                ->orderBy('id')
                ->chunkById(500, function (Collection $contacts) use ($columnKey): void {
                    foreach ($contacts as $contact) {
                        $extraData = (array) ($contact->extra_data ?? []);
                        if (! array_key_exists($columnKey, $extraData)) {
                            continue;
                        }

                        unset($extraData[$columnKey]);
                        $contact->update(['extra_data' => $extraData]);
                    }
                });
        });

        $this->forgetContactSheetMetadataCache();
        $this->contactSheetColumns = array_values(array_filter(
            $this->resolvedContactSheetColumns(),
            fn (array $column): bool => $column['key'] !== $columnKey
        ));

        foreach (array_keys($this->contactSheetRows) as $rowKey) {
            unset($this->contactSheetRows[$rowKey][$columnKey]);
        }

        if ($this->columnFilter === $columnKey) {
            $this->columnFilter = '';
            $this->columnValueFilter = '';
        }

        $this->editingRows = [];
        $this->syncSelectedContactIds();
        if ($this->shouldMaintainTrailingContactSheetRow()) {
            $this->ensureTrailingContactSheetRow();
        }

        session()->flash('success', 'Column deleted from all contacts.');
    }

    public function exportContactSheet(): mixed
    {
        $storedContacts = $this->storedContacts();
        $columns = $this->resolvedContactSheetColumns($storedContacts);
        $headers = array_map(fn (array $column): string => $column['label'], $columns);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');

        $rowNumber = 2;
        foreach ($storedContacts as $contact) {
            $row = $this->contactRow($contact, $columns);
            $sheet->fromArray(array_map(
                fn (array $column): string => (string) ($row[$column['key']] ?? ''),
                $columns
            ), null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'eamil_contacts_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return response()->download($tempPath, 'contacts-sheet.xlsx')->deleteFileAfterSend(true);
    }

    protected function contactSheetMetadataCacheKey(): string
    {
        return sprintf('client:%d:contacts:sheet-metadata', $this->clientProfile()->id);
    }

    protected function forgetContactSheetMetadataCache(): void
    {
        $this->contactSheetMetadataCache = null;
        Cache::forget($this->contactSheetMetadataCacheKey());
    }

    protected function contactSheetMetadata(): array
    {
        if ($this->contactSheetMetadataCache !== null) {
            return $this->contactSheetMetadataCache;
        }

        $this->contactSheetMetadataCache = Cache::remember(
            $this->contactSheetMetadataCacheKey(),
            now()->addMinutes(10),
            fn (): array => $this->buildContactSheetMetadata(),
        );

        return $this->contactSheetMetadataCache;
    }

    protected function buildContactSheetMetadata(): array
    {
        $clientId = $this->clientProfile()->id;
        $extraKeys = [];
        $suggestions = [
            'name' => [],
            'email' => [],
        ];
        $seenSuggestions = [
            'name' => [],
            'email' => [],
        ];

        foreach (EmailContact::query()
            ->where('company_id', $clientId)
            ->select(['id', 'name', 'email', 'extra_data', 'updated_at'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->cursor() as $contact) {
            $this->addContactSheetSuggestionValue($suggestions, $seenSuggestions, 'name', (string) ($contact->name ?? ''));
            $this->addContactSheetSuggestionValue($suggestions, $seenSuggestions, 'email', (string) ($contact->email ?? ''));

            foreach ((array) ($contact->extra_data ?? []) as $key => $value) {
                $columnKey = trim((string) $key);
                if ($columnKey === '' || in_array($columnKey, ['name', 'email'], true)) {
                    continue;
                }

                $extraKeys[$columnKey] = true;
                $suggestions[$columnKey] ??= [];
                $seenSuggestions[$columnKey] ??= [];
                $this->addContactSheetSuggestionValue($suggestions, $seenSuggestions, $columnKey, (string) $value);
            }
        }

        $sortedExtraKeys = collect(array_keys($extraKeys))
            ->sort(fn (string $left, string $right): int => strnatcasecmp($left, $right))
            ->values()
            ->all();

        return [
            'columns' => array_merge([
                ['key' => 'name', 'label' => 'Names'],
                ['key' => 'email', 'label' => 'Email'],
            ], array_map(fn (string $key): array => [
                'key' => $key,
                'label' => Str::headline($key),
            ], $sortedExtraKeys)),
            'suggestions' => $suggestions,
        ];
    }

    protected function addContactSheetSuggestionValue(array &$suggestions, array &$seenSuggestions, string $columnKey, string $value): void
    {
        if (count($suggestions[$columnKey] ?? []) >= 40) {
            return;
        }

        foreach ($this->valueParts($value) as $part) {
            $normalizedPart = strtolower($part);
            if ($normalizedPart === '' || isset($seenSuggestions[$columnKey][$normalizedPart])) {
                continue;
            }

            $seenSuggestions[$columnKey][$normalizedPart] = true;
            $suggestions[$columnKey][] = $part;

            if (count($suggestions[$columnKey]) >= 40) {
                break;
            }
        }
    }

    protected function initializeContactSheet(?int $contactId = null): void
    {
        $columns = $this->contactColumns();

        $this->contactSheetColumns = $columns;
        $this->contactSheetRows = [];
        $this->contactSheetDraftRows = [];
        $this->selectedContactSheetRowIds = [];
        $this->contactSheetRowSeed = 0;
        $this->newContactSheetColumn = '';
        $this->selectedListIds = [];

        if ($contactId !== null) {
            $clientId = $this->clientProfile()->id;
            $contact = EmailContact::query()
                ->where('company_id', $clientId)
                ->with([
                    'emailLists' => fn ($query) => $query
                        ->where('company_id', $clientId)
                        ->orderBy('name'),
                ])
                ->findOrFail($contactId);

            $this->selectedListIds = $contact->emailLists
                ->pluck('id')
                ->map(fn ($listId): int => (int) $listId)
                ->values()
                ->all();
            $this->contactSheetRows[$this->nextContactSheetRowKey()] = $this->makeContactSheetRow($columns, $contact);
        }

        if ($this->shouldMaintainTrailingContactSheetRow()) {
            $this->ensureTrailingContactSheetRow();
        }

        $this->resetValidation();
    }

    protected function initializeCreateListContext(): void
    {
        $listId = (int) request()->query('list', 0);
        if ($listId < 1) {
            return;
        }

        $list = $this->ownedList($listId);
        $this->createReturnListId = (int) $list->id;
        $this->selectedListIds = [$this->createReturnListId];
    }

    protected function shouldMaintainTrailingContactSheetRow(): bool
    {
        return $this->showCreatePage || ($this->showContactModal && $this->contactModalMode === 'create');
    }

    protected function resetContactSheet(): void
    {
        $this->contactSheetColumns = [];
        $this->contactSheetRows = [];
        $this->contactSheetDraftRows = [];
        $this->selectedContactSheetRowIds = [];
        $this->contactSheetRowSeed = 0;
        $this->newContactSheetColumn = '';
        $this->contactSheetListName = '';
        $this->createReturnListId = null;
    }

    protected function resolvedContactSheetColumns(?Collection $storedContacts = null): array
    {
        if ($this->contactSheetColumns !== []) {
            return $this->contactSheetColumns;
        }

        return $this->contactColumns($storedContacts);
    }

    protected function nextContactSheetRowKey(): string
    {
        $this->contactSheetRowSeed++;

        return 'row_'.$this->contactSheetRowSeed;
    }

    protected function makeBlankContactSheetRow(array $columns): array
    {
        $row = ['contact_id' => null];

        foreach ($columns as $column) {
            $row[$column['key']] = '';
        }

        return $row;
    }

    protected function makeContactSheetRow(array $columns, EmailContact $contact): array
    {
        $row = ['contact_id' => $contact->id];
        $contactRow = $this->contactRow($contact, $columns);

        foreach ($columns as $column) {
            $row[$column['key']] = (string) ($contactRow[$column['key']] ?? '');
        }

        return $row;
    }

    protected function contactSheetRowHasData(array $row, ?array $columns = null): bool
    {
        foreach ($columns ?? $this->resolvedContactSheetColumns() as $column) {
            if (trim((string) ($row[$column['key']] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function ensureTrailingContactSheetRow(): void
    {
        $columns = $this->resolvedContactSheetColumns();

        if ($this->contactSheetRows === []) {
            $this->contactSheetRows[$this->nextContactSheetRowKey()] = $this->makeBlankContactSheetRow($columns);

            return;
        }

        $lastKey = array_key_last($this->contactSheetRows);
        $lastRow = $lastKey !== null ? ($this->contactSheetRows[$lastKey] ?? []) : [];

        if ($this->contactSheetRowHasData($lastRow, $columns)) {
            $this->contactSheetRows[$this->nextContactSheetRowKey()] = $this->makeBlankContactSheetRow($columns);
        }
    }

    protected function contactSheetSelectableRowKeys(): array
    {
        return collect($this->contactSheetFilledRows())
            ->keys()
            ->map(fn ($rowKey): string => (string) $rowKey)
            ->values()
            ->all();
    }

    protected function contactSheetFilledRows(?array $columns = null): array
    {
        $columns = $columns ?? $this->resolvedContactSheetColumns();

        return collect($this->contactSheetRows)
            ->filter(fn (array $row): bool => ((int) ($row['contact_id'] ?? 0) > 0) || $this->contactSheetRowHasData($row, $columns))
            ->all();
    }

    protected function persistContactSheetRow(string $rowKey): ?int
    {
        if (! isset($this->contactSheetRows[$rowKey]) || ! is_array($this->contactSheetRows[$rowKey])) {
            return null;
        }

        $columns = $this->resolvedContactSheetColumns();
        $row = $this->contactSheetRows[$rowKey];
        foreach (($this->contactSheetDraftRows[$rowKey] ?? []) as $draftKey => $draftValue) {
            if (! array_key_exists($draftKey, $row) || trim((string) $row[$draftKey]) === '') {
                $row[$draftKey] = $draftValue;
            }
        }

        if (! $this->contactSheetRowHasData($row, $columns)) {
            if ($this->shouldMaintainTrailingContactSheetRow()) {
                $this->ensureTrailingContactSheetRow();
            }

            return null;
        }

        $rowPayload = [];
        foreach ($columns as $column) {
            $rowPayload[$column['key']] = trim((string) ($row[$column['key']] ?? ''));
        }
        foreach ($row as $key => $value) {
            $key = (string) $key;
            if ($key === 'contact_id' || array_key_exists($key, $rowPayload)) {
                continue;
            }

            $rowPayload[$key] = trim((string) $value);
        }

        if ((int) ($row['contact_id'] ?? 0) < 1 && $this->normalizedEmail($rowPayload['email'] ?? null) === '') {
            if ($this->shouldMaintainTrailingContactSheetRow()) {
                $this->ensureTrailingContactSheetRow();
            }

            return null;
        }

        $editModalListIds = $this->showContactModal && $this->contactModalMode === 'edit'
            ? $this->normalizedSelectedListIds($this->selectedListIds)
            : null;

        $contactId = DB::transaction(function () use ($row, $rowPayload, $columns, $editModalListIds): ?int {
            $client = $this->clientProfile();
            $current = (int) ($row['contact_id'] ?? 0) > 0
                ? EmailContact::query()
                    ->where('company_id', $client->id)
                    ->with('emailLists')
                    ->find((int) $row['contact_id'])
                : null;

            $payloadName = trim((string) ($rowPayload['name'] ?? ''));
            $email = ($normalizedEmail = $this->normalizedEmail($rowPayload['email'] ?? null)) !== ''
                ? $normalizedEmail
                : null;

            if ($email !== null && $this->isUnsubscribedEmail($client->id, $email)) {
                EmailContact::query()
                    ->where('company_id', $client->id)
                    ->whereRaw($this->normalizedEmailSqlExpression('email').' = ?', [$email])
                    ->update([
                        'status' => 'unsubscribed',
                        'unsubscribed_at' => now(),
                    ]);

                $this->addError('contactSheetRow', 'This email has unsubscribed and cannot be added again.');

                return null;
            }

            $extraData = [];

            foreach ($rowPayload as $key => $value) {
                if (in_array($key, ['name', 'email'], true)) {
                    continue;
                }

                $extraData[$key] = (string) $value;
            }

            $target = $email !== null
                ? EmailContact::query()
                    ->where('company_id', $client->id)
                    ->whereRaw($this->normalizedEmailSqlExpression('email').' = ?', [$email])
                    ->when($current, fn ($query) => $query->where('id', '!=', $current->id))
                    ->with('emailLists')
                    ->first()
                : null;

            if (! $target) {
                $target = $current ?? new EmailContact();
                $target->company_id = $client->id;
            }

            if ($current && $current->id !== $target->id) {
                $target->name = $this->mergeTextValues(
                    $target->name,
                    $current->name,
                    $payloadName !== '' ? $payloadName : null,
                );
                $target->extra_data = $this->mergeExtraDataPayloads(
                    (array) ($target->extra_data ?? []),
                    (array) ($current->extra_data ?? []),
                    $extraData,
                );
            } elseif ($target->exists && ! $current) {
                $target->name = $this->mergeTextValues(
                    $target->name,
                    $payloadName !== '' ? $payloadName : null,
                );
                $target->extra_data = $this->mergeExtraDataPayloads(
                    (array) ($target->extra_data ?? []),
                    $extraData,
                );
            } else {
                $target->name = $payloadName !== '' ? $payloadName : ($target->exists ? $target->name : null);
                $target->extra_data = $target->exists
                    ? array_merge((array) ($target->extra_data ?? []), $extraData)
                    : $extraData;
            }

            $target->email = $email;
            $target->save();

            if ($editModalListIds !== null) {
                $finalListIds = $current && $current->id !== $target->id
                    ? collect($editModalListIds)
                        ->merge($target->emailLists->pluck('id'))
                        ->unique()
                        ->values()
                        ->all()
                    : $editModalListIds;
                $target->emailLists()->sync($finalListIds);
            } elseif ($current && $current->id !== $target->id) {
                $target->emailLists()->syncWithoutDetaching($current->emailLists->pluck('id')->unique()->values()->all());
            }

            if ($current && $current->id !== $target->id) {
                $current->delete();
            }

            return (int) $target->id;
        });

        $storedContact = EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->with([
                'emailLists' => fn ($query) => $query
                    ->where('company_id', $this->clientProfile()->id)
                    ->orderBy('name'),
            ])
            ->find($contactId);

        if ($storedContact) {
            $this->contactSheetRows[$rowKey] = $this->makeContactSheetRow($columns, $storedContact);
            $this->contactSheetDraftRows[$rowKey] = $this->contactSheetRows[$rowKey];

            if ($editModalListIds !== null) {
                $this->selectedListIds = $storedContact->emailLists
                    ->pluck('id')
                    ->map(fn ($listId): int => (int) $listId)
                    ->values()
                    ->all();
            }
        }

        if (collect($columns)->pluck('key')->diff(collect($this->contactSheetMetadata()['columns'] ?? [])->pluck('key'))->isNotEmpty()) {
            $this->forgetContactSheetMetadataCache();
        }

        if ($this->shouldMaintainTrailingContactSheetRow()) {
            $this->ensureTrailingContactSheetRow();
        }
        $this->editingRows = [];
        $this->syncSelectedContactIds();

        return $contactId;
    }

    protected function contactSheetColumnSuggestions(array $columns): array
    {
        $metadataSuggestions = (array) ($this->contactSheetMetadata()['suggestions'] ?? []);
        $suggestions = [];

        foreach ($columns as $column) {
            $suggestions[$column['key']] = array_values($metadataSuggestions[$column['key']] ?? []);
        }

        return $suggestions;
    }
}
