<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use App\Services\ImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

trait QueriesContactManagerContacts
{
    protected function contactTableQuery(bool $withRelations = true): Builder
    {
        $clientId = $this->clientProfile()->id;
        $search = trim($this->search);
        $listId = is_numeric($this->listFilter) ? (int) $this->listFilter : 0;
        $columnFilter = trim($this->columnFilter);
        $columnValueFilter = trim($this->columnValueFilter);

        $query = EmailContact::query()
            ->where('company_id', $clientId);

        if ($this->contactListShowsInvalidData()) {
            $invalidReadyContactIds = $this->ownedContactIds($this->invalidReadyContactIds);

            $query->where(function (Builder $scopedQuery) use ($invalidReadyContactIds): void {
                $this->applyContactEmailValidityScope($scopedQuery, false);

                if ($invalidReadyContactIds !== []) {
                    $scopedQuery->orWhereIn('contacts.id', $invalidReadyContactIds);
                }
            });
        } else {
            $this->applyContactEmailValidityScope($query, true);
        }

        if ($withRelations) {
            $query->with([
                'emailLists' => fn ($relationQuery) => $relationQuery
                    ->where('company_id', $clientId)
                    ->orderBy('name'),
            ]);
        }

        if ($listId > 0) {
            $query->whereHas('emailLists', fn ($listQuery) => $listQuery
                ->where('lists.company_id', $clientId)
                ->where('lists.id', $listId));
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $searchQuery) use ($clientId, $like): void {
                $searchQuery
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('extra_data', 'like', $like)
                    ->orWhereHas('emailLists', fn ($listQuery) => $listQuery
                        ->where('lists.company_id', $clientId)
                        ->where('lists.name', 'like', $like));
            });
        }

        if ($columnFilter !== '' && $columnValueFilter !== '') {
            $like = '%'.$columnValueFilter.'%';

            $query->where(function (Builder $filterQuery) use ($columnFilter, $like): void {
                if ($columnFilter === 'name') {
                    $filterQuery->where('name', 'like', $like);

                    return;
                }

                if ($columnFilter === 'email') {
                    $filterQuery->where('email', 'like', $like);

                    return;
                }

                $filterQuery->where('extra_data', 'like', '%"'.$columnFilter.'"%')
                    ->where('extra_data', 'like', $like);
            });
        }

        return $this->contactListShowsInvalidData()
            ? $query->orderByDesc('id')
            : $query
                ->orderByDesc('updated_at')
                ->orderByDesc('id');
    }

    protected function filteredContactIds(): array
    {
        return $this->contactTableQuery(false)
            ->pluck('contacts.id')
            ->map(fn ($contactId): int => (int) $contactId)
            ->unique()
            ->values()
            ->all();
    }

    protected function storedContactCount(): int
    {
        return $this->contactListShowsInvalidData()
            ? $this->invalidContactCount()
            : $this->validContactCount();
    }

    protected function displayContactCount(): int
    {
        if ($this->contactListShowsInvalidData()) {
            return $this->invalidContactCount();
        }

        $query = EmailContact::query()
            ->where('company_id', $this->clientProfile()->id);

        $this->applyContactEmailValidityScope($query, true);

        return (int) ($query
            ->selectRaw('COUNT(DISTINCT '. $this->normalizedEmailSqlExpression('email') . ') as aggregate')
            ->value('aggregate') ?? 0);
    }

    protected function validContactCount(): int
    {
        return $this->scopedContactCount(false);
    }

    protected function invalidContactCount(): int
    {
        return $this->scopedContactCount(true);
    }

    protected function scopedContactCount(bool $invalid): int
    {
        $query = EmailContact::query()
            ->where('company_id', $this->clientProfile()->id);

        $this->applyContactEmailValidityScope($query, ! $invalid);

        return (int) $query->count();
    }

}
