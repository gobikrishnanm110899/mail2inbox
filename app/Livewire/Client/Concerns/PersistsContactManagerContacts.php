<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use App\Services\ImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

trait PersistsContactManagerContacts
{
    public function saveContact(): void
    {
        $client = $this->clientProfile();
        $validated = $this->validate([
            'contactName' => ['nullable', 'string', 'max:120'],
            'contactEmail' => ['nullable', 'email', 'max:190'],
            'selectedListIds' => ['nullable', 'array'],
            'selectedListIds.*' => [
                'integer',
                Rule::exists('lists', 'id')->where(fn ($query) => $query->where('company_id', $client->id)),
            ],
            'contactFields' => ['array'],
            'contactFields.*.key' => ['nullable', 'string', 'max:120'],
            'contactFields.*.value' => ['nullable', 'string', 'max:500'],
        ]);

        $extraData = $this->normalizedExtraData();
        if ($extraData === null) {
            return;
        }

        $email = $this->normalizedEmail($validated['contactEmail'] ?? null);
        $name = trim((string) ($validated['contactName'] ?? ''));
        $selectedListIds = collect($validated['selectedListIds'] ?? [])
            ->map(fn ($listId): int => (int) $listId)
            ->unique()
            ->values()
            ->all();

        if ($name === '' && $email === '' && $extraData === []) {
            $this->addError('contactName', 'Add at least a name, email, or one extra value.');

            return;
        }

        DB::transaction(function () use ($client, $email, $name, $extraData, $selectedListIds): void {
            $current = $this->editingContactId
                ? EmailContact::query()
                    ->where('company_id', $client->id)
                    ->with('emailLists')
                    ->findOrFail($this->editingContactId)
                : null;

            $target = $email !== ''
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

            $target->name = $this->mergeTextValues(
                $target->name,
                $current && $current->id !== $target->id ? $current->name : null,
                $name !== '' ? $name : null,
            );
            $target->email = $email !== '' ? $email : null;
            $target->extra_data = $this->mergeExtraDataPayloads(
                (array) ($target->extra_data ?? []),
                (array) ($current && $current->id !== $target->id ? ($current->extra_data ?? []) : []),
                $extraData,
            );
            $target->save();

            if ($current && $current->id !== $target->id) {
                $mergedListIds = collect($selectedListIds)
                    ->merge($current->emailLists->pluck('id'))
                    ->merge($target->emailLists->pluck('id'))
                    ->unique()
                    ->values()
                    ->all();
                $target->emailLists()->sync($mergedListIds);
                $current->delete();
            } elseif ($current) {
                $target->emailLists()->sync($selectedListIds);
            } elseif ($selectedListIds !== []) {
                $target->emailLists()->syncWithoutDetaching($selectedListIds);
            }
        });

        $this->forgetContactSheetMetadataCache();
        $this->editingRows = [];
        $this->syncSelectedContactIds();
        session()->flash('success', $this->editingContactId
            ? 'Contact updated successfully.'
            : 'Contact added successfully.');

        $this->closeContactModal();
        $this->resetPage('contactsPage');
    }

}
