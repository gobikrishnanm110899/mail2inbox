<?php

namespace App\Services;

use App\Models\Company;
use App\Models\EmailContact;
use Illuminate\Support\Facades\DB;

class ContactRowEditingService
{
    public function save(Company $company, array $payload, ?int $contactId = null, array $attachListIds = []): int
    {
        return DB::transaction(function () use ($company, $payload, $contactId, $attachListIds): int {
            $current = $contactId
                ? EmailContact::query()
                    ->where('company_id', $company->id)
                    ->with('emailLists')
                    ->findOrFail($contactId)
                : null;

            $target = $payload['email']
                ? EmailContact::query()
                    ->where('company_id', $company->id)
                    ->whereRaw($this->normalizedEmailSqlExpression('email').' = ?', [$payload['email']])
                    ->when($current, fn ($query) => $query->where('id', '!=', $current->id))
                    ->with('emailLists')
                    ->first()
                : null;

            if ($target) {
                $target->name = $this->mergeTextValues($target->name, $payload['name']);
                $target->email = $payload['email'];
                $target->extra_data = $this->mergeExtraDataPayloads((array) ($target->extra_data ?? []), $payload['extra_data']);
                $target->save();
            } else {
                $target = $current ?? new EmailContact();
                $target->company_id = $company->id;
                $target->fill([
                    'name' => $payload['name'],
                    'email' => $payload['email'],
                    'extra_data' => $payload['extra_data'],
                ]);
                $target->save();
            }

            $listIds = collect($attachListIds)
                ->merge($current?->emailLists->pluck('id') ?? [])
                ->map(fn ($listId): int => (int) $listId)
                ->filter(fn (int $listId): bool => $listId > 0)
                ->unique()
                ->values()
                ->all();

            if ($listIds !== []) {
                $target->emailLists()->syncWithoutDetaching($listIds);
            }

            if ($current && $current->id !== $target->id) {
                $current->delete();
            }

            return (int) $target->id;
        });
    }

    protected function normalizedEmailSqlExpression(string $column): string
    {
        return sprintf(
            "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(%s), ' ', ''), CHAR(9), ''), CHAR(10), ''), CHAR(13), ''))",
            $column
        );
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
}
