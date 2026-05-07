<?php

namespace App\Livewire\Client\Concerns;

use Illuminate\Support\Collection;

trait InteractsWithEditableContactRows
{
    protected function syncContactEditingRows(
        ?Collection $contacts = null,
        ?array $columns = null,
        bool $preserveDraftRows = false,
        bool $appendBlankDraftRow = false,
    ): void {
        if ($contacts === null) {
            $this->editingRows = [];

            return;
        }

        $columns = $columns ?? $this->contactColumns();
        $rows = [];

        foreach ($contacts as $contact) {
            $rows[(string) $contact->id] = $this->contactRow($contact, $columns);
        }

        $draftRows = collect();

        if ($preserveDraftRows) {
            $draftRows = collect($this->editingRows)
                ->filter(fn ($row, $rowKey): bool => ! ctype_digit((string) $rowKey) && is_array($row))
                ->map(fn (array $row): array => $this->normalizeEditingRow($row, $columns));

            foreach ($draftRows as $rowKey => $row) {
                if ($this->editingRowHasData($row, $columns)) {
                    $rows[(string) $rowKey] = $row;
                }
            }
        }

        if ($appendBlankDraftRow) {
            $blankRowKey = $draftRows
                ->filter(fn (array $row): bool => ! $this->editingRowHasData($row, $columns))
                ->keys()
                ->map(fn ($rowKey): string => (string) $rowKey)
                ->first();

            if (! is_string($blankRowKey) || $blankRowKey === '') {
                $blankRowKey = $this->nextEditingRowKey();
            }

            $rows[$blankRowKey] = $draftRows[$blankRowKey] ?? $this->makeBlankEditingRow($columns);
        }

        if ($this->editingRows !== $rows) {
            $this->editingRows = $rows;
        }
    }

    protected function makeBlankEditingRow(array $columns): array
    {
        $row = [];

        foreach ($columns as $column) {
            $row[$column['key']] = '';
        }

        return $row;
    }

    protected function normalizeEditingRow(array $row, array $columns): array
    {
        $normalizedRow = $this->makeBlankEditingRow($columns);

        foreach ($columns as $column) {
            $normalizedRow[$column['key']] = trim((string) ($row[$column['key']] ?? ''));
        }

        return $normalizedRow;
    }

    protected function editingRowHasData(array $row, array $columns): bool
    {
        foreach ($columns as $column) {
            if (trim((string) ($row[$column['key']] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function nextEditingRowKey(): string
    {
        $this->editingRowSeed++;

        return 'draft_'.$this->editingRowSeed;
    }

    protected function editingRowPayload(string|int $rowKey): array
    {
        $row = collect($this->editingRows[$rowKey] ?? [])
            ->map(fn ($value): string => trim((string) $value))
            ->all();
        $extraData = $row;
        unset($extraData['name'], $extraData['email']);

        return [
            'name' => trim((string) ($row['name'] ?? '')) !== '' ? trim((string) $row['name']) : null,
            'email' => ($email = $this->normalizedEmail($row['email'] ?? null)) !== '' ? $email : null,
            'extra_data' => $extraData,
        ];
    }
}
