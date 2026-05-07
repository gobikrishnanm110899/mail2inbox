<?php

namespace App\Livewire\Client\Concerns;

use App\Models\Company;
use App\Models\EmailContact;
use App\Models\EmailList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait InteractsWithEmailListWorkspace
{
    use HasClientProfile;

    protected function ownedList(int $listId): EmailList
    {
        return EmailList::query()
            ->where('company_id', $this->clientProfile()->id)
            ->findOrFail($listId);
    }

    protected function ownedContact(int $contactId): EmailContact
    {
        return EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->findOrFail($contactId);
    }

    protected function contactRow(EmailContact $contact, array $columns): array
    {
        $extraData = is_array($contact->extra_data) ? $contact->extra_data : [];
        $row = [];

        foreach ($columns as $column) {
            $row[$column['key']] = trim((string) match ($column['key']) {
                'name' => $contact->name ?? '',
                'email' => $contact->email ?? '',
                default => $extraData[$column['key']] ?? '',
            });
        }

        return $row;
    }

    protected function filterColumns(array $columns): array
    {
        return $columns;
    }

    protected function emptyFilterRule(): array
    {
        return ['column' => '', 'operator' => 'contains', 'value' => ''];
    }

    protected function applyContactFilters(Collection $contacts, array $columns, string $search, string $rowView, array $filterRules): Collection
    {
        $search = trim($search);
        $rules = collect($filterRules)
            ->filter(fn ($rule): bool => is_array($rule)
                && filled($rule['column'] ?? null)
                && (filled($rule['value'] ?? null) || in_array($rule['operator'] ?? '', ['empty', 'not_empty'], true)))
            ->values();

        return $contacts->filter(function (EmailContact $contact) use ($columns, $search, $rules): bool {
            if ($search !== '' && ! $this->rowMatchesSearch($contact, $columns, $search)) {
                return false;
            }

            foreach ($rules as $rule) {
                if (! $this->rowMatchesRule($contact, $columns, $rule)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    protected function rowMatchesSearch(EmailContact $contact, array $columns, string $search): bool
    {
        $haystack = strtolower(implode(' ', array_values($this->contactRow($contact, $columns))));

        return str_contains($haystack, strtolower($search));
    }

    protected function rowMatchesRule(EmailContact $contact, array $columns, array $rule): bool
    {
        $left = strtolower(trim($this->filterCellValue($contact, $columns, (string) ($rule['column'] ?? ''))));
        $right = strtolower(trim((string) ($rule['value'] ?? '')));
        $operator = (string) ($rule['operator'] ?? 'contains');

        return match ($operator) {
            'equals' => $left === $right,
            'not_equals' => $left !== $right,
            'starts_with' => str_starts_with($left, $right),
            'ends_with' => str_ends_with($left, $right),
            'gt' => $this->compareValues($left, $right) > 0,
            'lt' => $this->compareValues($left, $right) < 0,
            'empty' => $left === '',
            'not_empty' => $left !== '',
            default => str_contains($left, $right),
        };
    }

    protected function compareValues(string $left, string $right): int
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left <=> (float) $right;
        }

        return strcmp($left, $right);
    }

    protected function filterCellValue(EmailContact $contact, array $columns, string $column): string
    {
        return (string) ($this->contactRow($contact, $columns)[$column] ?? '');
    }

    protected function paginateCollection(Collection $items, int $perPage, string $pageName): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);
        $results = $items->forPage($page, $perPage)->values();

        return new LengthAwarePaginator($results, $items->count(), $perPage, $page, [
            'path' => request()->url(),
            'pageName' => $pageName,
        ]);
    }

    protected function rowsToSnapshot(array $rows, array $columns): array
    {
        return array_map(function (array $row) use ($columns): array {
            return array_map(fn (array $column): string => (string) ($row[$column['key']] ?? ''), $columns);
        }, $rows);
    }

    protected function normalizedEmailSqlExpression(string $column = 'email'): string
    {
        return sprintf(
            "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(%s), ' ', ''), CHAR(9), ''), CHAR(10), ''), CHAR(13), ''))",
            $column
        );
    }

    protected function validEmailSqlPattern(): string
    {
        return '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$';
    }

    protected function applyContactEmailValidityScope(Builder|Relation $query, bool $valid, string $column = 'email'): Builder|Relation
    {
        $normalizedEmailSql = $this->normalizedEmailSqlExpression($column);
        $emailPatternOperator = DB::connection()->getDriverName() === 'sqlite' ? 'LIKE' : 'REGEXP';
        $emailPattern = $emailPatternOperator === 'LIKE' ? '%@%.%' : $this->validEmailSqlPattern();

        if ($valid) {
            return $query
                ->whereNotNull($column)
                ->whereRaw($normalizedEmailSql." <> ''")
                ->whereRaw($normalizedEmailSql.' '.$emailPatternOperator.' ?', [$emailPattern]);
        }

        return $query->where(function (Builder $invalidQuery) use ($normalizedEmailSql, $column, $emailPatternOperator, $emailPattern): void {
            $invalidQuery
                ->whereNull($column)
                ->orWhereRaw($normalizedEmailSql." = ''")
                ->orWhereRaw($normalizedEmailSql.' NOT '.$emailPatternOperator.' ?', [$emailPattern]);
        });
    }

    protected function normalizedEmail(?string $email): string
    {
        return strtolower(preg_replace('/\s+/', '', trim((string) $email)) ?? '');
    }

    protected function hasValidEmail(?string $email): bool
    {
        $normalizedEmail = $this->normalizedEmail($email);

        return $normalizedEmail !== ''
            && filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    protected function mergeTextValues(?string ...$values): ?string
    {
        $parts = collect($values)
            ->flatMap(fn (?string $value): array => $this->valueParts($value))
            ->filter(fn (string $value): bool => $value !== '')
            ->unique(fn (string $value): string => strtolower($value))
            ->values();

        return $parts->isEmpty() ? null : $parts->implode(' / ');
    }

    protected function valueParts(?string $value): array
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

    protected function mergeExtraDataPayloads(array ...$payloads): array
    {
        $keys = collect($payloads)
            ->flatMap(fn (array $payload): array => array_keys($payload))
            ->unique()
            ->sort(fn (string $left, string $right): int => strnatcasecmp($left, $right))
            ->values();

        $merged = [];

        foreach ($keys as $key) {
            $values = array_map(fn (array $payload): ?string => array_key_exists($key, $payload) ? (string) $payload[$key] : null, $payloads);
            $combined = $this->mergeTextValues(...$values);
            $wasPresent = collect($payloads)->contains(fn (array $payload): bool => array_key_exists($key, $payload));

            if ($combined !== null || $wasPresent) {
                $merged[$key] = $combined ?? '';
            }
        }

        return $merged;
    }

    protected function resolveEmailFromRow(array $row): string
    {
        foreach ($row as $value) {
            $email = strtolower(trim((string) $value));

            if ($email !== '' && (filter_var($email, FILTER_VALIDATE_EMAIL) || str_contains($email, '@'))) {
                return $email;
            }
        }

        return '';
    }
}
