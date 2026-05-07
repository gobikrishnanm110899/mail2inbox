<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use App\Services\ImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

trait ManagesContactListsAndBulkActions
{
    public function openCreateListModal(string $source = 'auto'): void
    {
        $this->createListSource = in_array($source, ['selected', 'auto'], true) ? $source : 'auto';
        $this->newListName = '';
        $this->selectedCreateListIds = $this->selectedContactsSharedListIds(
            $this->validSelectedContactIds($this->selectedContactIds)
        );
        $this->showCreateListModal = true;
        $this->resetValidation();
    }

    public function closeCreateListModal(): mixed
    {
        $this->showCreateListModal = false;
        $this->createListSource = 'selected';
        $this->newListName = '';
        $this->selectedCreateListIds = [];
        $this->resetValidation();

        if ((string) request()->query('modal', '') === 'list') {
            return $this->redirectRoute($this->currentContactsListRouteName(), navigate: true);
        }

        return null;
    }

    public function createList(): mixed
    {
        $contactIds = $this->validSelectedContactIds($this->selectedContactIds);
        if ($contactIds === []) {
            $this->addError('selectedCreateListIds', 'Select at least one contact before adding to a list.');

            return null;
        }

        $validated = $this->validate([
            'newListName' => ['nullable', 'string', 'max:120'],
            'selectedCreateListIds' => ['nullable', 'array'],
            'selectedCreateListIds.*' => [
                'integer',
                Rule::exists('lists', 'id')->where(
                    fn ($query) => $query->where('company_id', $this->clientProfile()->id)
                ),
            ],
        ]);

        $service = app(ImportService::class);
        $client = $this->clientProfile();
        $selectedListIds = $this->normalizedSelectedListIds($validated['selectedCreateListIds'] ?? []);
        $newListName = trim((string) ($validated['newListName'] ?? ''));

        if ($selectedListIds === [] && $newListName === '') {
            $this->addError('createListAction', 'Choose an existing list, enter a new list name, or do both.');

            return null;
        }

        $updatedExistingListCount = 0;

        foreach ($selectedListIds as $listId) {
            $service->attachContactsToList($this->ownedList($listId), $contactIds);
            $updatedExistingListCount++;
        }

        $createdListName = null;
        if ($newListName !== '') {
            $createdListName = $service->createListFromContacts($client, $newListName, $contactIds)->name;
        }

        $this->closeCreateListModal();
        session()->flash(
            'success',
            $this->createListAssignmentMessage(count($contactIds), $updatedExistingListCount, $createdListName)
        );

        return null;
    }

    public function confirmDeleteContact(int $contactId): void
    {
        $contact = EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->findOrFail($contactId);

        $label = trim((string) ($contact->name ?? ''));
        if ($label === '') {
            $label = trim((string) ($contact->email ?? ''));
        }
        if ($label === '') {
            $label = 'Selected contact';
        }

        $this->deletingContactId = $contact->id;
        $this->deletingContactLabel = $label;
        $this->deletingSelection = false;
        $this->deletingContactsCount = 1;
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingContactId = null;
        $this->deletingContactLabel = '';
        $this->deletingSelection = false;
        $this->deletingContactsCount = 0;
    }

    public function confirmDeleteSelectedContacts(): void
    {
        $selectedIds = $this->validSelectedContactIds($this->selectedContactIds);

        if ($selectedIds === []) {
            return;
        }

        $this->deletingContactId = null;
        $this->deletingContactLabel = '';
        $this->deletingSelection = true;
        $this->deletingContactsCount = count($selectedIds);
        $this->showDeleteModal = true;
    }

    public function deleteContact(): void
    {
        $clientId = $this->clientProfile()->id;
        $selectedCount = 0;

        if ($this->deletingSelection) {
            $selectedIds = $this->validSelectedContactIds($this->selectedContactIds);
            if ($selectedIds === []) {
                $this->closeDeleteModal();

                return;
            }

            $selectedCount = count($selectedIds);
            $contacts = EmailContact::query()
                ->where('company_id', $clientId)
                ->whereIn('id', $selectedIds)
                ->get();
            $contactIds = $contacts
                ->flatMap(fn (EmailContact $contact) => $this->editableContactGroup($contact)->pluck('id'))
                ->map(fn ($contactId): int => (int) $contactId)
                ->unique()
                ->values()
                ->all();
        } else {
            if (! $this->deletingContactId) {
                return;
            }

            $contact = EmailContact::query()
                ->where('company_id', $clientId)
                ->findOrFail($this->deletingContactId);
            $contactIds = $this->editableContactGroup($contact)
                ->pluck('id')
                ->map(fn ($contactId): int => (int) $contactId)
                ->all();
        }

        DB::transaction(function () use ($contactIds): void {
            $contacts = EmailContact::query()->whereIn('id', $contactIds)->get();

            foreach ($contacts as $storedContact) {
                $storedContact->emailLists()->detach();
                $storedContact->delete();
            }
        });

        $message = $this->deletingSelection
            ? sprintf('%d selected contacts were deleted from the account contacts.', $selectedCount)
            : sprintf('%s was deleted from the account contacts.', $this->deletingContactLabel);

        $this->closeDeleteModal();
        $this->selectedContactIds = [];
        $this->forgetContactSheetMetadataCache();
        $this->editingRows = [];
        $this->syncSelectedContactIds();
        $this->resetPage('contactsPage');
        session()->flash('success', $message);
    }

    public function selectAllFilteredContacts(): void
    {
        $this->selectedContactIds = $this->filteredContactIds();
    }

    public function toggleFilteredSelection(): void
    {
        $filteredContactIds = $this->filteredContactIds();

        if ($filteredContactIds === []) {
            return;
        }

        $selectedIds = collect($this->validSelectedContactIds($this->selectedContactIds));
        $allFilteredSelected = collect($filteredContactIds)->every(
            fn (int $contactId): bool => $selectedIds->contains($contactId)
        );

        $this->selectedContactIds = $allFilteredSelected
            ? $selectedIds
                ->reject(fn (int $contactId): bool => in_array($contactId, $filteredContactIds, true))
                ->values()
                ->all()
            : $selectedIds
                ->merge($filteredContactIds)
                ->unique()
                ->values()
                ->all();
    }

    public function clearSelectedContacts(): void
    {
        $this->selectedContactIds = [];
    }

}
