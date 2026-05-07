<?php

namespace App\Services;

use App\Helpers\FileHelper;
use App\Models\Company;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\Import;
use App\Models\UnsubscribeLog;
use App\Models\ImportRow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use SplFileObject;

class ImportService
{
    public function importList(Company $client, string $listName, ?UploadedFile $file = null): EmailList
    {
        if (! $file) {
            return $this->createEmptyList($client, $listName);
        }

        $dataset = $this->parseUploadDataset($file);

        return $this->createListFromRows($client, trim($listName), $dataset['column_schema'], $dataset['rows'], [
            'uploaded_file_name' => $file->getClientOriginalName(),
            'stored_file_path' => $this->storeUpload($file),
            'settings' => $dataset['settings'],
        ]);
    }

    public function importContacts(Company $client, UploadedFile $file, ?string $listName = null): array
    {
        $dataset = $this->parseUploadDataset($file);
        $rows = $dataset['rows'];

        if ($rows === []) {
            throw new RuntimeException('The uploaded file has no contact rows.');
        }

        $storedFilePath = $this->storeUpload($file);
        $cleanListName = trim((string) $listName);

        return DB::transaction(function () use ($client, $file, $storedFilePath, $cleanListName, $dataset, $rows): array {
            $list = null;
            if ($cleanListName !== '') {
                $list = EmailList::query()->create([
                    'company_id' => $client->id,
                    'name' => $cleanListName,
                ]);
            }

            $import = Import::query()->create([
                'company_id' => $client->id,
                'name' => $cleanListName !== '' ? $cleanListName : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'uploaded_file_name' => $file->getClientOriginalName(),
                'stored_file_path' => $storedFilePath,
                'total_count' => 0,
                'valid_count' => 0,
                'invalid_count' => 0,
                'last_imported_at' => now(),
            ]);

            $contactIds = [];
            $importRows = [];

            foreach ($rows as $row) {
                $storage = $this->splitRowStoragePayload($row, $dataset['column_schema'], $dataset['settings']);
                $contact = $this->firstOrCreateContact($client->id, $storage['email'], $storage['name'], $storage['extra_data']);
                if ($contact && ! $contact->isUnsubscribed()) {
                    $contactIds[$contact->id] = $contact->id;
                }
                $importRows[] = [
                    'import_id' => $import->id,
                    'raw_data' => $this->encodeJsonPayload($storage['raw_data']),
                    'is_processed' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($importRows, 500) as $chunk) {
                ImportRow::query()->insert($chunk);
            }

            if ($list && $contactIds !== []) {
                $list->contacts()->syncWithoutDetaching(array_values($contactIds));
            }

            $import->update([
                'total_count' => count($importRows),
                'valid_count' => count($importRows),
                'invalid_count' => 0,
            ]);

            return [
                'list' => $list?->refresh(),
                'import' => $import->fresh(),
                'imported_count' => count($importRows),
                'unique_contacts_count' => count($contactIds),
                'contact_ids' => array_values($contactIds),
            ];
        });
    }

    public function createEmptyList(Company $client, string $listName): EmailList
    {
        $listName = trim($listName);

        if ($listName === '') {
            throw new RuntimeException('List name is required.');
        }

        return EmailList::query()->create([
            'company_id' => $client->id,
            'name' => $listName,
        ])->refresh();
    }

    public function createListFromRows(Company $client, string $listName, array $columnSchema, array $rows, array $meta = []): EmailList
    {
        $listName = trim($listName);

        if ($listName === '') {
            throw new RuntimeException('List name is required.');
        }

        $schema = $this->normalizeColumnSchema($columnSchema);
        $normalizedRows = array_map(fn (array $row): array => $this->normalizeDataRow($row, $schema), $rows);
        $settings = $this->finalizeSettings($meta['settings'] ?? [], $schema, $normalizedRows);

        return DB::transaction(function () use ($client, $listName, $schema, $normalizedRows, $settings, $meta) {
            $list = EmailList::query()->create([
                'company_id' => $client->id,
                'name' => $listName,
            ]);

            $import = null;
            $importRows = [];
            $contactIds = [];

            if (! empty($meta['uploaded_file_name']) || ! empty($meta['stored_file_path'])) {
                $import = Import::query()->create([
                    'company_id' => $client->id,
                    'name' => $listName,
                    'uploaded_file_name' => $meta['uploaded_file_name'] ?? null,
                    'stored_file_path' => $meta['stored_file_path'] ?? null,
                    'total_count' => 0,
                    'valid_count' => 0,
                    'invalid_count' => 0,
                    'last_imported_at' => now(),
                ]);
            }

            foreach ($normalizedRows as $row) {
                $storage = $this->splitRowStoragePayload($row, $schema, $settings);
                $contact = $this->firstOrCreateContact($client->id, $storage['email'], $storage['name'], $storage['extra_data']);
                if ($contact && ! $contact->isUnsubscribed()) {
                    $contactIds[$contact->id] = $contact->id;
                }

                if ($import) {
                    $importRows[] = [
                        'import_id' => $import->id,
                        'raw_data' => $this->encodeJsonPayload($storage['raw_data']),
                        'is_processed' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if ($contactIds !== []) {
                $list->contacts()->syncWithoutDetaching(array_values($contactIds));
            }

            if ($import && $importRows !== []) {
                foreach (array_chunk($importRows, 500) as $chunk) {
                    ImportRow::query()->insert($chunk);
                }

                $import->update([
                    'total_count' => count($importRows),
                    'valid_count' => count($importRows),
                    'invalid_count' => 0,
                ]);
            }

            return $list->refresh();
        });
    }

    public function createListFromContacts(Company $client, string $listName, array $contactIds = []): EmailList
    {
        $list = $this->createEmptyList($client, $listName);

        return $contactIds === []
            ? $list
            : $this->attachContactsToList($list, $contactIds);
    }

    public function attachContactsToList(EmailList $list, array $contactIds): EmailList
    {
        $cleanIds = collect($contactIds)
            ->map(fn ($contactId): int => (int) $contactId)
            ->filter(fn (int $contactId): bool => $contactId > 0)
            ->unique()
            ->values()
            ->all();

        if ($cleanIds === []) {
            return $list->refresh();
        }

        $validIds = EmailContact::query()
            ->where('company_id', $list->company_id)
            ->whereIn('id', $cleanIds)
            ->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'unsubscribed');
            })
            ->whereDoesntHave('emailLists', fn ($query) => $query->whereKey($list->id))
            ->pluck('id')
            ->map(fn ($contactId): int => (int) $contactId)
            ->all();

        if ($validIds !== []) {
            $list->contacts()->syncWithoutDetaching($validIds);
        }

        return $list->refresh();
    }

    public function removeContactFromList(EmailList $list, EmailContact $contact): EmailList
    {
        DB::transaction(function () use ($list, $contact): void {
            $storedList = EmailList::query()->findOrFail($list->id);
            $storedContact = EmailContact::query()
                ->where('company_id', $storedList->company_id)
                ->findOrFail($contact->id);

            $storedList->contacts()->detach($storedContact->id);
        });

        return $list->refresh();
    }

    public function deleteContactFromAccount(EmailContact $contact): void
    {
        DB::transaction(function () use ($contact): void {
            $storedContact = EmailContact::query()->findOrFail($contact->id);
            $storedContact->emailLists()->detach();
            $storedContact->delete();
        });
    }

    public function deleteList(EmailList $list): void
    {
        DB::transaction(function () use ($list): void {
            $storedList = EmailList::query()->findOrFail($list->id);
            $storedList->contacts()->detach();
            $storedList->delete();
        });
    }

    public function rowsFromContacts(EmailList $list, ?array $targetSchema = null, ?array $sourceSchema = null): array
    {
        $sourceSchema ??= $this->columnSchema($list);
        $targetSchema ??= $sourceSchema;

        return $list->contacts()
            ->where('company_id', $list->company_id)
            ->orderBy('name')
            ->orderBy('email')
            ->get()
            ->map(function (EmailContact $contact) use ($sourceSchema, $targetSchema): array {
                $row = $this->rowFromStoredContact($contact, $sourceSchema);

                return $this->mapRowToSchema($row, $sourceSchema, $targetSchema);
            })
            ->all();
    }

    public function columnSchema(EmailList $list): array
    {
        return $list->columns();
    }

    private function firstOrCreateContact(int $companyId, ?string $email, ?string $name, array $extraData): ?EmailContact
    {
        if ($email === null || $email === '') {
            return EmailContact::query()->create([
                'company_id' => $companyId,
                'name' => $name,
                'email' => null,
                'extra_data' => $extraData,
            ]);
        }

        if ($this->isUnsubscribedEmail($companyId, $email)) {
            $contact = EmailContact::query()->firstOrCreate([
                'company_id' => $companyId,
                'email' => $email,
            ], [
                'name' => $name,
                'extra_data' => $extraData,
                'status' => 'unsubscribed',
                'unsubscribed_at' => now(),
            ]);

            $contact->emailLists()->detach();
            $contact->update([
                'status' => 'unsubscribed',
                'unsubscribed_at' => $contact->unsubscribed_at ?: now(),
            ]);

            return $contact;
        }

        $contact = EmailContact::query()->firstOrCreate([
            'company_id' => $companyId,
            'email' => $email,
        ], [
            'name' => $name,
            'extra_data' => $extraData,
        ]);

        if (! $contact->wasRecentlyCreated) {
            $contact->update([
                'name' => $this->mergeStoredTextValues($contact->name, $name),
                'extra_data' => $this->mergeStoredExtraData((array) ($contact->extra_data ?? []), $extraData),
            ]);
        }

        return $contact;
    }

    private function isUnsubscribedEmail(int $companyId, string $email): bool
    {
        return UnsubscribeLog::query()
            ->where('company_id', $companyId)
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($email))])
            ->exists();
    }

    private function parseUploadDataset(UploadedFile $file): array
    {
        $rawRows = array_values(array_filter(iterator_to_array($this->rows($file), false), fn (array $row): bool => $this->rowHasContent($row)));

        if ($rawRows === []) {
            return [
                'column_schema' => $this->normalizeColumnSchema([
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'email', 'label' => 'Email'],
                ]),
                'raw_headers' => ['Name', 'Email'],
                'raw_rows' => [],
                'rows' => [],
                'settings' => [
                    'has_header' => false,
                    'name_column_key' => 'name',
                    'email_column_key' => 'email',
                ],
            ];
        }

        $trimmedRows = array_map(fn (array $row): array => array_map(fn ($value): string => trim((string) $value), $row), $rawRows);
        $hasHeader = $this->detectHeader($trimmedRows[0] ?? [], $trimmedRows[1] ?? []);
        $maxColumns = max(array_map('count', $trimmedRows));
        $headerLabels = $hasHeader
            ? array_pad($trimmedRows[0], $maxColumns, '')
            : array_map(fn (int $index): string => 'Column '.($index + 1), range(0, max(0, $maxColumns - 1)));
        $schema = $this->normalizeColumnSchema($headerLabels);
        $dataRows = $hasHeader ? array_slice($trimmedRows, 1) : $trimmedRows;
        $rows = [];

        foreach ($dataRows as $row) {
            if (! $this->rowHasContent($row)) {
                continue;
            }

            $rows[] = $this->normalizeDataRow($row, $schema);
        }

        return [
            'column_schema' => $schema,
            'raw_headers' => $hasHeader ? ($rawRows[0] ?? array_column($schema, 'label')) : array_column($schema, 'label'),
            'raw_rows' => $rawRows,
            'rows' => $rows,
            'settings' => $this->finalizeSettings([
                'has_header' => $hasHeader,
            ], $schema, $rows),
        ];
    }

    private function finalizeSettings(array $settings, array $schema, array $rows): array
    {
        $settings['name_column_key'] ??= $this->findColumnKeyByNeedle($schema, ['name', 'full name', 'first name']);
        $settings['email_column_key'] ??= $this->findColumnKeyByNeedle($schema, ['email', 'email address']);

        if (($settings['name_column_key'] ?? null) === null && $rows !== []) {
            $settings['name_column_key'] = $this->findFallbackNameColumn($schema, $rows, (string) ($settings['email_column_key'] ?? ''));
        }

        return $settings;
    }

    private function findFallbackNameColumn(array $schema, array $rows, string $emailKey): ?string
    {
        foreach ($schema as $column) {
            if ($column['key'] === $emailKey) {
                continue;
            }

            $values = collect($rows)
                ->map(fn (array $row): string => trim((string) ($row[$column['key']] ?? '')))
                ->filter()
                ->values();

            if ($values->isEmpty()) {
                continue;
            }

            $looksLikeNames = $values->contains(fn (string $value): bool => ! filter_var($value, FILTER_VALIDATE_EMAIL));
            if ($looksLikeNames) {
                return $column['key'];
            }
        }

        return null;
    }

    private function normalizeColumnSchema(array $columns): array
    {
        $normalized = [];
        $usedKeys = [];

        foreach (array_values($columns) as $index => $column) {
            $label = is_array($column)
                ? trim((string) ($column['label'] ?? $column['key'] ?? ''))
                : trim((string) $column);

            if ($label === '') {
                $label = 'Column '.($index + 1);
            }

            $preferredKey = is_array($column) ? trim((string) ($column['key'] ?? '')) : $label;
            $key = $this->uniqueColumnKey($preferredKey !== '' ? $preferredKey : $label, $usedKeys, $index + 1);
            $normalized[] = ['key' => $key, 'label' => $label];
            $usedKeys[] = $key;
        }

        return $normalized;
    }

    private function uniqueColumnKey(string $value, array $usedKeys, int $position): string
    {
        $base = trim(Str::snake(Str::ascii($value)), '_');
        $base = $base !== '' ? $base : 'column_'.$position;
        $candidate = $base;
        $suffix = 2;

        while (in_array($candidate, $usedKeys, true)) {
            $candidate = $base.'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function normalizeDataRow(array $row, array $schema): array
    {
        $normalized = [];

        if (array_is_list($row)) {
            foreach ($schema as $index => $column) {
                $normalized[$column['key']] = trim((string) ($row[$index] ?? ''));
            }

            return $normalized;
        }

        foreach ($schema as $column) {
            $normalized[$column['key']] = trim((string) ($row[$column['key']] ?? ''));
        }

        return $normalized;
    }

    private function rowFromStoredContact(EmailContact $contact, array $schema): array
    {
        $row = array_merge((array) ($contact->extra_data ?? []), [
            'name' => (string) ($contact->name ?? ''),
            'email' => (string) ($contact->email ?? ''),
        ]);

        return $this->normalizeDataRow($row, $schema);
    }

    private function mapRowToSchema(array $row, array $sourceSchema, array $targetSchema): array
    {
        $mapped = [];

        foreach ($targetSchema as $targetColumn) {
            $match = collect($sourceSchema)->first(function (array $sourceColumn) use ($targetColumn): bool {
                return strtolower($sourceColumn['label']) === strtolower($targetColumn['label'])
                    || $sourceColumn['key'] === $targetColumn['key'];
            });

            $mapped[$targetColumn['key']] = $match ? (string) ($row[$match['key']] ?? '') : '';
        }

        return $mapped;
    }

    private function findColumnKeyByNeedle(array $schema, array $needles): ?string
    {
        foreach ($schema as $column) {
            $haystack = strtolower($column['label'].' '.$column['key']);

            foreach ($needles as $needle) {
                if (str_contains($haystack, strtolower($needle))) {
                    return $column['key'];
                }
            }
        }

        return null;
    }

    private function extractEmailFromRow(array $row, array $schema, array $settings): string
    {
        $emailKey = $settings['email_column_key'] ?? null;

        if ($emailKey && filled($row[$emailKey] ?? null)) {
            return (string) $row[$emailKey];
        }

        foreach ($schema as $column) {
            $value = trim((string) ($row[$column['key']] ?? ''));
            if ($value !== '' && (filter_var($value, FILTER_VALIDATE_EMAIL) || str_contains($value, '@'))) {
                return $value;
            }
        }

        return '';
    }

    private function extractNameFromRow(array $row, array $schema, array $settings): string
    {
        $nameKey = $settings['name_column_key'] ?? null;
        $emailValue = $this->extractEmailFromRow($row, $schema, $settings);

        if ($nameKey && filled($row[$nameKey] ?? null)) {
            return trim((string) $row[$nameKey]);
        }

        foreach ($schema as $column) {
            $value = trim((string) ($row[$column['key']] ?? ''));
            if ($value === '' || $value === $emailValue || filter_var($value, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            return $value;
        }

        return '';
    }

    private function splitRowStoragePayload(array $row, array $schema, array $settings): array
    {
        $normalized = $this->normalizeDataRow($row, $schema);
        $extraData = $normalized;
        unset($extraData['name'], $extraData['email']);

        $name = $this->extractNameFromRow($normalized, $schema, $settings);
        $email = $this->normalizedEmail($this->extractEmailFromRow($normalized, $schema, $settings));

        return [
            'name' => $name !== '' ? $name : null,
            'email' => $email,
            'extra_data' => $extraData,
            'raw_data' => $normalized,
        ];
    }

    private function encodeJsonPayload(array $value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        if (! is_string($encoded)) {
            throw new RuntimeException('Unable to encode imported row data as JSON.');
        }

        return $encoded;
    }

    private function rows(UploadedFile $file): iterable
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        if (! $path || ! is_readable($path)) {
            throw new RuntimeException('Uploaded file could not be read.');
        }

        if (in_array($extension, ['csv', 'txt'], true)) {
            yield from $this->csvRows($path);

            return;
        }

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            if (! class_exists(IOFactory::class)) {
                throw new RuntimeException('Excel imports require PhpSpreadsheet to be installed.');
            }

            yield from $this->spreadsheetRows($path);

            return;
        }

        throw new RuntimeException('Unsupported file type.');
    }

    private function csvRows(string $path): iterable
    {
        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY);
        $file->setCsvControl(',');

        foreach ($file as $row) {
            yield $this->normalizeImportedRow($row);
        }
    }

    private function spreadsheetRows(string $path): iterable
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();
        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        for ($row = 1; $row <= $highestRow; $row++) {
            $values = [];

            for ($column = 1; $column <= $highestColumnIndex; $column++) {
                $values[] = (string) $sheet->getCell([$column, $row])->getFormattedValue();
            }

            yield $this->normalizeImportedRow($values);
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }

    private function normalizeImportedRow(array|false $row): array
    {
        if (! is_array($row)) {
            return [];
        }

        $values = array_map(fn ($value): string => is_scalar($value) || $value === null ? (string) ($value ?? '') : '', array_values($row));

        while ($values !== [] && trim((string) end($values)) === '') {
            array_pop($values);
        }

        return $values;
    }

    private function detectHeader(array $firstRow, array $secondRow): bool
    {
        $common = ['name', 'full name', 'first name', 'last name', 'email', 'email address', 'category', 'company', 'date', 'year', 'phone', 'status'];

        foreach ($firstRow as $cell) {
            if (in_array(strtolower(trim((string) $cell)), $common, true)) {
                return true;
            }
        }

        $firstFilled = array_values(array_filter($firstRow, fn ($value): bool => trim((string) $value) !== ''));
        $secondFilled = array_values(array_filter($secondRow, fn ($value): bool => trim((string) $value) !== ''));

        if ($firstFilled === [] || $secondFilled === []) {
            return false;
        }

        $firstLooksLikeLabels = collect($firstFilled)->every(fn ($value): bool => ! filter_var($value, FILTER_VALIDATE_EMAIL) && ! preg_match('/\d/', (string) $value));
        $secondLooksLikeData = collect($secondFilled)->contains(fn ($value): bool => filter_var($value, FILTER_VALIDATE_EMAIL) || preg_match('/\d/', (string) $value));

        return $firstLooksLikeLabels && $secondLooksLikeData;
    }

    private function rowHasContent(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    private function normalizedEmail(string $value): string
    {
        return strtolower(trim($value));
    }

    private function mergeStoredExtraData(array ...$payloads): array
    {
        $keys = collect($payloads)
            ->flatMap(fn (array $payload): array => array_keys($payload))
            ->unique()
            ->sort(fn (string $left, string $right): int => strnatcasecmp($left, $right))
            ->values();

        $merged = [];

        foreach ($keys as $key) {
            $values = array_map(fn (array $payload): ?string => array_key_exists($key, $payload) ? (string) $payload[$key] : null, $payloads);
            $combined = $this->mergeStoredTextValues(...$values);
            $wasPresent = collect($payloads)->contains(fn (array $payload): bool => array_key_exists($key, $payload));

            if ($combined !== null || $wasPresent) {
                $merged[$key] = $combined ?? '';
            }
        }

        return $merged;
    }

    private function mergeStoredTextValues(?string ...$values): ?string
    {
        $parts = collect($values)
            ->flatMap(fn (?string $value): array => $this->splitStoredTextValue($value))
            ->filter(fn (string $value): bool => $value !== '')
            ->unique(fn (string $value): string => strtolower($value))
            ->values();

        return $parts->isEmpty() ? null : $parts->implode(' / ');
    }

    private function splitStoredTextValue(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [];
        }

        $parts = preg_split('/\s*\/\s*/', $value) ?: [$value];

        return array_values(array_filter(
            array_map(fn ($part): string => trim((string) $part), $parts),
            fn (string $part): bool => $part !== ''
        ));
    }

    private function storeUpload(UploadedFile $file): string
    {
        $sourcePath = $file->getRealPath();

        if (! $sourcePath || ! is_readable($sourcePath)) {
            throw new RuntimeException('Uploaded file could not be read for saving.');
        }

        $targetDirectory = FileHelper::ensureDirectory(public_path('uploads/excel'));
        $fileName = FileHelper::makeSafeFileName($file->getClientOriginalName());
        $targetPath = $targetDirectory.DIRECTORY_SEPARATOR.$fileName;

        if (! @copy($sourcePath, $targetPath)) {
            throw new RuntimeException('Uploaded file could not be saved. Check the public/uploads/excel folder permissions.');
        }

        return 'uploads/excel/'.$fileName;
    }
}
