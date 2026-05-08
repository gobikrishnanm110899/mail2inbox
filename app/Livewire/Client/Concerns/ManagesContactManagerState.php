<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use App\Services\ImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

trait ManagesContactManagerState
{
    protected function routeContactId(): ?int
    {
        $routeContact = request()->route('contact');

        if ($routeContact instanceof EmailContact) {
            return (int) $routeContact->id;
        }

        $contactId = is_numeric($routeContact) ? (int) $routeContact : 0;

        return $contactId > 0 ? $contactId : null;
    }

    protected function showsContactSheetPage(): bool
    {
        return $this->showCreatePage || $this->showInvalidContactEditPage;
    }

    protected function contactListShowsInvalidData(): bool
    {
        return $this->showInvalidContactsPage;
    }

    protected function currentContactsListRouteName(): string
    {
        return $this->contactListShowsInvalidData()
            ? 'client.contacts.invalid'
            : 'client.contacts';
    }

    public function updated(string $property): void
    {
        if (! in_array($property, ['upload', 'uploadListName'], true)) {
            return;
        }

        $this->validateOnly($property, [
            'upload' => ['required', 'file', 'mimes:csv,txt,xls,xlsx', 'max:5120'],
            'uploadListName' => ['nullable', 'string', 'max:120'],
        ]);
    }

    public function updatedSelectedContactIds(): void
    {
        $cleanIds = $this->validSelectedContactIds($this->selectedContactIds);

        if ($cleanIds !== array_values($this->selectedContactIds)) {
            $this->selectedContactIds = $cleanIds;
        }
    }

    public function updatedSelectedListIds(): void
    {
        $cleanIds = $this->normalizedSelectedListIds($this->selectedListIds);
        $currentIds = array_values(array_map(fn ($listId): int => (int) $listId, $this->selectedListIds));

        if ($cleanIds !== $currentIds) {
            $this->selectedListIds = $cleanIds;
        }

        if (! ($this->showContactModal && $this->contactModalMode === 'edit')) {
            return;
        }

        $rowKey = array_key_first($this->contactSheetRows);
        if ($rowKey === null) {
            return;
        }

        $contactId = (int) ($this->contactSheetRows[$rowKey]['contact_id'] ?? 0);
        if ($contactId < 1) {
            return;
        }

        $this->syncEditModalListSelection($contactId);
    }

    public function updatedSelectedCreateListIds(): void
    {
        $cleanIds = $this->normalizedSelectedListIds($this->selectedCreateListIds);
        $currentIds = array_values(array_map(fn ($listId): int => (int) $listId, $this->selectedCreateListIds));

        if ($cleanIds !== $currentIds) {
            $this->selectedCreateListIds = $cleanIds;
        }
    }

    public function updatedUploadSelectedListIds(): void
    {
        $cleanIds = $this->normalizedSelectedListIds($this->uploadSelectedListIds);
        $currentIds = array_values(array_map(fn ($listId): int => (int) $listId, $this->uploadSelectedListIds));

        if ($cleanIds !== $currentIds) {
            $this->uploadSelectedListIds = $cleanIds;
        }
    }

    public function setMode(string $mode): void
    {
        if (! in_array($mode, ['view', 'edit'], true)) {
            return;
        }

        $this->mode = $mode;
        $this->editingRows = [];
        $this->resetPage('contactsPage');
    }

    public function promoteInvalidContact(int $contactId): mixed
    {
        $contact = EmailContact::query()
            ->where('company_id', $this->clientProfile()->id)
            ->findOrFail($contactId);

        if (! $this->hasValidEmail($contact->email)) {
            session()->flash('error', 'Add a valid email address before moving this row to Contacts.');

            return null;
        }

        $this->invalidReadyContactIds = collect($this->ownedContactIds($this->invalidReadyContactIds))
            ->reject(fn (int $readyContactId): bool => $readyContactId === $contact->id)
            ->values()
            ->all();

        session()->flash('success', 'The corrected contact is now available in Contacts.');

        return null;
    }

    public function updatingSearch(): void
    {
        $this->resetPage('contactsPage');
    }

    public function updatingListFilter(): void
    {
        $this->resetPage('contactsPage');
    }

    public function updatingColumnFilter(): void
    {
        $this->columnValueFilter = '';
        $this->resetPage('contactsPage');
    }

    public function updatingColumnValueFilter(): void
    {
        $this->resetPage('contactsPage');
    }

    public function updatedEditingRows($value, string $key): void
    {
        if ($this->mode !== 'edit') {
            return;
        }

        $contactId = (int) explode('.', $key)[0];
        if ($contactId < 1 || ! isset($this->editingRows[$contactId]) || ! is_array($this->editingRows[$contactId])) {
            return;
        }

        $this->saveEditingRow($contactId);
    }

    public function clearHighlight(): void
    {
        $this->highlightContactId = null;
    }

    public function addField(): void
    {
        $this->contactFields[] = ['key' => '', 'value' => ''];
    }

    public function removeField(int $index): void
    {
        unset($this->contactFields[$index]);
        $this->contactFields = array_values($this->contactFields);

        if ($this->contactFields === []) {
            $this->contactFields = [['key' => '', 'value' => '']];
        }
    }

    protected function resetContactForm(): void
    {
        $this->editingContactId = null;
        $this->contactName = '';
        $this->contactEmail = '';
        $this->selectedListIds = [];
        $this->contactFields = [['key' => '', 'value' => '']];
        $this->resetValidation();
    }

    protected function normalizedExtraData(): ?array
    {
        $extraData = [];

        foreach ($this->contactFields as $index => $field) {
            $rawKey = trim((string) ($field['key'] ?? ''));
            if ($rawKey === '') {
                continue;
            }

            $key = trim(Str::snake(Str::ascii($rawKey)), '_');
            if ($key === '') {
                continue;
            }

            if (in_array($key, ['name', 'email'], true)) {
                $this->addError('contactFields.'.$index.'.key', 'Field name cannot be name or email.');

                return null;
            }

            $extraData[$key] = trim((string) ($field['value'] ?? ''));
        }

        return $extraData;
    }

}
