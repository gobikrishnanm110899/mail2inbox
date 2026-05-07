<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EmailContact;
use App\Services\ImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

trait ManagesContactModals
{
    public function openCreateModal(): void
    {
        $this->contactModalMode = 'create';
        $this->initializeContactSheet();
        $this->showContactModal = true;
    }

    public function openEditModal(int $contactId): void
    {
        $this->contactModalMode = 'edit';
        $this->initializeContactSheet($contactId);
        $this->showContactModal = true;
    }

    public function closeContactModal(): mixed
    {
        $this->showContactModal = false;
        $this->contactModalMode = 'create';
        $this->resetContactSheet();
        $this->resetContactForm();

        if ((string) request()->query('modal', '') === 'contact') {
            return $this->redirectRoute($this->currentContactsListRouteName(), navigate: true);
        }

        return null;
    }

    public function saveCreateContactRow(): mixed
    {
        $columns = $this->resolvedContactSheetColumns();
        $rowKeys = collect($this->contactSheetFilledRows($columns))
            ->keys()
            ->map(fn ($rowKey): string => (string) $rowKey)
            ->values();

        if ($rowKeys->isEmpty()) {
            $this->addError('contactSheetRow', 'Add at least one value before saving.');

            return null;
        }

        $this->resetValidation('contactSheetRow');

        $selectedListIds = $this->normalizedSelectedListIds($this->selectedListIds);
        $savedContactIds = [];
        foreach ($rowKeys as $rowKey) {
            $contactId = $this->persistContactSheetRow($rowKey);
            if ($contactId !== null) {
                $savedContactIds[] = $contactId;
            }
        }

        $savedContactIds = array_values(array_unique(array_map(fn ($contactId): int => (int) $contactId, $savedContactIds)));
        if ($savedContactIds === []) {
            $this->addError('contactSheetRow', 'The contact rows could not be saved. Please try again.');

            return null;
        }

        $replaceSelectedLists = $this->showInvalidContactEditPage
            && count($savedContactIds) === 1
            && $this->routeContactId() !== null
            && (int) $savedContactIds[0] === (int) $this->routeContactId();
        $this->syncListsToContacts($savedContactIds, $selectedListIds, $replaceSelectedLists);
        $this->forgetContactSheetMetadataCache();
        $this->editingRows = [];
        $this->syncSelectedContactIds();
        session()->flash('success', count($savedContactIds) === 1
            ? 'Contact saved successfully.'
            : sprintf('%d contact rows were saved successfully.', count($savedContactIds)));

        $highlightContactId = (int) end($savedContactIds);
        if ($this->showCreatePage && $this->createReturnListId !== null) {
            return $this->redirectRoute('client.lists.workspace', [
                'list' => $this->createReturnListId,
                'mode' => 'edit',
                'highlight' => $highlightContactId,
            ], navigate: true);
        }

        $redirectRoute = $this->contactHasValidEmail($highlightContactId)
            ? 'client.contacts'
            : 'client.contacts.invalid';

        return $this->redirectRoute($redirectRoute, ['highlight' => $highlightContactId], navigate: true);
    }

    public function saveEditContactModal(): mixed
    {
        if (! ($this->showContactModal && $this->contactModalMode === 'edit')) {
            return null;
        }

        $rowKey = array_key_first($this->contactSheetRows);
        if ($rowKey === null) {
            $this->addError('contactSheetRow', 'No contact row is available to save.');

            return null;
        }

        $contactId = $this->persistContactSheetRow((string) $rowKey);
        if ($contactId === null) {
            $this->addError('contactSheetRow', 'Update at least one value before saving.');

            return null;
        }

        $this->highlightContactId = $contactId;
        session()->flash('success', 'Contact updated successfully.');

        return $this->closeContactModal();
    }

    public function openUploadModal(): void
    {
        $this->showUploadModal = true;
        $this->upload = null;
        $this->uploadListName = '';
        $this->uploadSelectedListIds = [];
        $this->resetValidation();
    }

    public function closeUploadModal(): mixed
    {
        $this->showUploadModal = false;
        $this->upload = null;
        $this->uploadListName = '';
        $this->uploadSelectedListIds = [];
        $this->resetValidation();

        if ((string) request()->query('modal', '') === 'upload') {
            return $this->redirectRoute($this->currentContactsListRouteName(), navigate: true);
        }

        return null;
    }

    public function saveUploadedContacts(): void
    {
        $client = $this->clientProfile();
        $validated = $this->validate([
            'upload' => ['required', 'file', 'mimes:csv,txt,xls,xlsx', 'max:5120'],
            'uploadListName' => ['nullable', 'string', 'max:120'],
            'uploadSelectedListIds' => ['nullable', 'array'],
            'uploadSelectedListIds.*' => [
                'integer',
                Rule::exists('lists', 'id')->where(fn ($query) => $query->where('company_id', $client->id)),
            ],
        ]);

        $service = app(ImportService::class);
        $selectedListIds = $this->normalizedSelectedListIds($validated['uploadSelectedListIds'] ?? []);
        $uploadListName = trim((string) ($validated['uploadListName'] ?? ''));

        if ($selectedListIds === [] && $uploadListName === '') {
            $uploadListName = $this->defaultUploadListName();
        }

        try {
            $result = $service->importContacts(
                $client,
                $this->upload,
                $uploadListName,
            );

            $contactIds = collect($result['contact_ids'] ?? [])
                ->map(fn ($contactId): int => (int) $contactId)
                ->filter(fn (int $contactId): bool => $contactId > 0)
                ->unique()
                ->values()
                ->all();

            if ($selectedListIds !== [] && $contactIds !== []) {
                $lists = $client->emailLists()
                    ->whereIn('id', $selectedListIds)
                    ->get();

                foreach ($lists as $list) {
                    $service->attachContactsToList($list, $contactIds);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('upload', 'Contact upload failed. Please try again with a valid CSV or Excel file.');

            return;
        }

        $this->closeUploadModal();
        $this->forgetContactSheetMetadataCache();
        $this->editingRows = [];
        $this->syncSelectedContactIds();
        $this->resetPage('contactsPage');

        $message = sprintf('%d rows were imported into this company contacts.', (int) ($result['imported_count'] ?? 0));
        if ($selectedListIds !== []) {
            $message .= sprintf(' Added the uploaded contacts to %d existing list(s).', count($selectedListIds));
        }
        if (($result['list'] ?? null) !== null) {
            $message .= sprintf(' A new list named "%s" was created.', $result['list']->name);
        }

        session()->flash('success', $message);
    }

}
