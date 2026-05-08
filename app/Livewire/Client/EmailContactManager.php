<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\InteractsWithContactDisplayRows;
use App\Livewire\Client\Concerns\InteractsWithContactSheet;
use App\Livewire\Client\Concerns\InteractsWithEditableContactRows;
use App\Livewire\Client\Concerns\InteractsWithEmailListWorkspace;
use App\Livewire\Client\Concerns\ManagesContactListsAndBulkActions;
use App\Livewire\Client\Concerns\ManagesContactListSelection;
use App\Livewire\Client\Concerns\ManagesContactManagerState;
use App\Livewire\Client\Concerns\ManagesContactModals;
use App\Livewire\Client\Concerns\PersistsContactManagerContacts;
use App\Livewire\Client\Concerns\QueriesContactManagerContacts;
use App\Traits\HasPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.client')]
#[Title('Contacts | Eamil')]
class EmailContactManager extends Component
{
    use HasPagination;
    use InteractsWithContactDisplayRows;
    use InteractsWithContactSheet;
    use InteractsWithEditableContactRows;
    use InteractsWithEmailListWorkspace;
    use ManagesContactListsAndBulkActions;
    use ManagesContactListSelection;
    use ManagesContactManagerState {
        ManagesContactManagerState::updatingSearch insteadof HasPagination;
    }
    use ManagesContactModals;
    use PersistsContactManagerContacts;
    use QueriesContactManagerContacts;
    use WithFileUploads;

    public string $mode = 'view';
    public string $search = '';
    public string $listFilter = '';
    public string $columnFilter = '';
    public string $columnValueFilter = '';
    public bool $showCreatePage = false;
    public bool $showInvalidContactsPage = false;
    public bool $showInvalidContactEditPage = false;
    public bool $showContactModal = false;
    public string $contactModalMode = 'create';
    public ?int $highlightContactId = null;
    public ?int $editingContactId = null;
    public string $contactName = '';
    public string $contactEmail = '';
    public array $selectedListIds = [];
    public array $contactFields = [];
    public array $editingRows = [];
    public array $selectedContactIds = [];
    public array $contactSheetColumns = [];
    public array $contactSheetRows = [];
    public array $contactSheetDraftRows = [];
    public array $selectedContactSheetRowIds = [];
    public int $contactSheetRowSeed = 0;
    public string $newContactSheetColumn = '';
    public string $contactSheetListName = '';
    public ?int $createReturnListId = null;

    public bool $showUploadModal = false;
    public $upload = null;
    public string $uploadListName = '';
    public array $uploadSelectedListIds = [];

    public bool $showCreateListModal = false;
    public string $createListSource = 'selected';
    public string $newListName = '';
    public array $selectedCreateListIds = [];
    public array $invalidReadyContactIds = [];

    public bool $showDeleteModal = false;
    public ?int $deletingContactId = null;
    public string $deletingContactLabel = '';
    public bool $deletingSelection = false;
    public int $deletingContactsCount = 0;

    protected ?array $contactSheetMetadataCache = null;

    public function mount(): void
    {
        $this->showCreatePage = request()->routeIs('client.contacts.create');
        $this->showInvalidContactsPage = request()->routeIs('client.contacts.invalid');
        $this->showInvalidContactEditPage = request()->routeIs('client.contacts.invalid.edit');
        $this->highlightContactId = ($highlightId = (int) request()->query('highlight', 0)) > 0 ? $highlightId : null;

        $this->resetContactForm();
        $this->syncSelectedContactIds();
        $this->invalidReadyContactIds = $this->ownedContactIds($this->invalidReadyContactIds);

        if ($this->showCreatePage) {
            $this->initializeContactSheet();
            $this->initializeCreateListContext();

            return;
        }

        if ($this->showInvalidContactEditPage) {
            $contactId = $this->routeContactId();
            abort_if($contactId === null, 404);

            $this->initializeContactSheet($contactId);

            return;
        }

        if ($this->showInvalidContactsPage) {
            $this->mode = 'edit';
        }

        match ((string) request()->query('modal', '')) {
            'contact' => $this->openCreateModal(),
            'upload' => $this->openUploadModal(),
            'list' => $this->openCreateListModal('selected'),
            default => null,
        };
    }

    public function render()
    {
        $client = $this->clientProfile();
        $lists = $client->emailLists()
            ->withCount('contacts')
            ->orderBy('name')
            ->get();
        $columns = $this->contactColumns();
        $columnFilterOptions = collect($columns)
            ->mapWithKeys(fn (array $column): array => [$column['key'] => $column['label']])
            ->all();
        $columnFilterValues = $this->columnFilter !== ''
            ? array_values((array) ($this->contactSheetMetadata()['suggestions'][$this->columnFilter] ?? []))
            : [];

        if ($this->columnFilter !== '' && ! array_key_exists($this->columnFilter, $columnFilterOptions)) {
            $this->columnFilter = '';
            $this->columnValueFilter = '';
            $columnFilterValues = [];
        }

        $selectedContactIds = $this->validSelectedContactIds($this->selectedContactIds);
        $invalidReadyContactIds = $this->ownedContactIds($this->invalidReadyContactIds);
        if ($invalidReadyContactIds !== $this->invalidReadyContactIds) {
            $this->invalidReadyContactIds = $invalidReadyContactIds;
        }
        $showSheetPage = $this->showsContactSheetPage();
        $contactSheetColumns = ($showSheetPage || $this->showContactModal)
            ? $this->resolvedContactSheetColumns()
            : [];
        $contactSheetSuggestionColumns = ($showSheetPage || $this->showContactModal)
            ? $contactSheetColumns
            : ($this->mode === 'edit' ? $columns : []);
        $contactSheetSuggestions = $contactSheetSuggestionColumns !== []
            ? $this->contactSheetColumnSuggestions($contactSheetSuggestionColumns)
            : [];
        $contactSheetSelectableRowKeys = $this->contactSheetSelectableRowKeys();
        $selectedContactSheetRowIds = collect($this->selectedContactSheetRowIds)
            ->map(fn ($rowKey): string => (string) $rowKey)
            ->filter(fn (string $rowKey): bool => in_array($rowKey, $contactSheetSelectableRowKeys, true))
            ->unique()
            ->values()
            ->all();
        $allContactSheetRowsSelected = count($contactSheetSelectableRowKeys) > 0
            && count($selectedContactSheetRowIds) === count($contactSheetSelectableRowKeys)
            && collect($contactSheetSelectableRowKeys)->every(
                fn (string $rowKey): bool => in_array($rowKey, $selectedContactSheetRowIds, true)
            );
        $contactSheetSelection = [
            'selected_rows' => count($selectedContactSheetRowIds),
            'available_rows' => count($contactSheetSelectableRowKeys),
            'all_rows_selected' => $allContactSheetRowsSelected,
        ];

        if ($showSheetPage) {
            $isInvalidEditPage = $this->showInvalidContactEditPage;
            $createBackUrl = $this->createReturnListId !== null
                ? route('client.lists.workspace', ['list' => $this->createReturnListId, 'mode' => 'edit'])
                : route('client.contacts');

            return view('livewire.client.email-contact-create', [
                'lists' => $lists,
                'contactSheetColumns' => $contactSheetColumns,
                'contactSheetSuggestions' => $contactSheetSuggestions,
                'contactSheetSelection' => $contactSheetSelection,
                'sheetPage' => [
                    'single_row' => $isInvalidEditPage,
                    'title' => $isInvalidEditPage ? 'Fix invalid contact' : 'Add data row',
                    'description' => null,
                    'back_url' => $isInvalidEditPage ? route('client.contacts.invalid') : $createBackUrl,
                    'back_label' => $isInvalidEditPage ? 'Back to invalid data' : ($this->createReturnListId !== null ? 'Back to list' : 'Back to contacts'),
                    'cancel_label' => $isInvalidEditPage ? 'Back to invalid data' : 'Cancel',
                    'submit_label' => $isInvalidEditPage ? 'Save contact' : 'Save rows',
                    'show_bulk_actions' => ! $isInvalidEditPage,
                ],
            ]);
        }

        $contactsQuery = $this->contactTableQuery();
        $contacts = (clone $contactsQuery)->paginate(15, ['contacts.*'], 'contactsPage');
        $filteredContactsCount = (int) $contacts->total();
        $filteredSelectedCount = $selectedContactIds === []
            ? 0
            : (int) $this->contactTableQuery(false)
                ->whereIn('contacts.id', $selectedContactIds)
                ->count();
        $tableMode = $this->mode;

        if ($tableMode === 'edit') {
            $this->syncEditingRows($contacts->getCollection(), $columns);
        } else {
            $this->editingRows = [];
        }

        return view('livewire.client.email-contact-manager', [
            'contacts' => $contacts,
            'lists' => $lists,
            'columns' => $columns,
            'contactSheetColumns' => $contactSheetColumns,
            'contactSheetSuggestions' => $contactSheetSuggestions,
            'highlightContactId' => $this->highlightContactId,
            'normalizedSearch' => trim($this->search),
            'selectedListLabel' => $lists->firstWhere('id', (int) $this->listFilter)?->name,
            'columnFilterOptions' => $columnFilterOptions,
            'columnFilterValues' => $columnFilterValues,
            'selectedColumnLabel' => $columnFilterOptions[$this->columnFilter] ?? null,
            'selection' => [
                'selected_contacts' => count($selectedContactIds),
                'filtered_selected_contacts' => $filteredSelectedCount,
                'filtered_contacts' => $filteredContactsCount,
                'all_filtered_selected' => $filteredContactsCount > 0 && $filteredSelectedCount === $filteredContactsCount,
            ],
            'contactSheetSelection' => $contactSheetSelection,
            'tableMode' => $tableMode,
            'isInvalidContactsPage' => $this->contactListShowsInvalidData(),
            'pageHeading' => $this->contactListShowsInvalidData() ? 'Invalid contact data' : 'Client contacts',
            'pageDescription' => null,
            'invalidReadyContactIds' => $invalidReadyContactIds,
            'stats' => [
                'unique_emails' => $this->displayContactCount(),
                'stored_rows' => $this->storedContactCount(),
                'lists' => $lists->count(),
                'columns' => max(0, count($columns) - 2),
                'filtered_contacts' => $filteredContactsCount,
                'selected_contacts' => count($selectedContactIds),
                'invalid_rows_total' => $this->invalidContactCount(),
                'valid_rows_total' => $this->validContactCount(),
            ],
        ]);
    }

}
