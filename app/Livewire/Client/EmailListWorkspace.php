<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\InteractsWithEmailListWorkspace;
use App\Livewire\Client\Concerns\InteractsWithEditableContactRows;
use App\Models\EmailContact;
use App\Services\ImportService;
use App\Traits\HasPagination;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Email List Workspace | Eamil')]
class EmailListWorkspace extends Component
{
    use HasPagination;
    use InteractsWithEditableContactRows;
    use InteractsWithEmailListWorkspace;

    public int $listId;
    public string $mode = 'view';
    public string $renameName = '';
    public string $memberSearch = '';
    public string $librarySearch = '';
    public bool $showAttachModal = false;
    public array $selectedAttachIds = [];
    public array $editingRows = [];
    public ?int $highlightContactId = null;
    public int $editingRowSeed = 0;

    protected ?array $contactMetadataCache = null;

    public function mount(int $list, string $mode): void
    {
        abort_unless(in_array($mode, ['view', 'edit'], true), 404);

        $this->listId = $list;
        $this->mode = $mode;
        $this->highlightContactId = ($highlightId = (int) request()->query('highlight', 0)) > 0 ? $highlightId : null;
        $this->hydrateListState();
    }

    public function updatingMemberSearch(): void
    {
        $this->resetPage('membersPage');
    }

    public function updatingLibrarySearch(): void
    {
        $this->resetPage('membersPage');
    }

    public function setMode(string $mode): mixed
    {
        abort_unless(in_array($mode, ['view', 'edit'], true), 404);

        return redirect()->route('client.lists.workspace', ['list' => $this->listId, 'mode' => $mode]);
    }

    public function clearHighlight(): void
    {
        $this->highlightContactId = null;
    }

    public function renameSelectedList(): void
    {
        $validated = $this->validate([
            'renameName' => ['required', 'string', 'max:120'],
        ]);

        $list = $this->ownedList($this->listId);
        $list->update(['name' => trim($validated['renameName'])]);
        $this->hydrateListState();
        session()->flash('success', 'List name updated.');
    }

    public function openAttachModal(): void
    {
        $this->selectedAttachIds = [];
        $this->librarySearch = '';
        $this->showAttachModal = true;
        $this->resetValidation();
    }

    public function closeAttachModal(): void
    {
        $this->showAttachModal = false;
        $this->selectedAttachIds = [];
        $this->librarySearch = '';
        $this->resetValidation();
    }

    public function addSelectedContacts(): void
    {
        $client = $this->clientProfile();
        $validated = $this->validate([
            'selectedAttachIds' => ['required', 'array', 'min:1'],
            'selectedAttachIds.*' => [
                'integer',
                Rule::exists('contacts', 'id')->where(fn ($query) => $query->where('company_id', $client->id)),
            ],
        ]);

        $attachIdsQuery = EmailContact::query()
            ->where('company_id', $client->id)
            ->whereIn('id', $validated['selectedAttachIds']);
        $this->applyContactEmailValidityScope($attachIdsQuery, true);

        $attachIds = $attachIdsQuery
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($attachIds === []) {
            $this->addError('selectedAttachIds', 'Select at least one contact with a valid email.');

            return;
        }

        app(ImportService::class)->attachContactsToList($this->ownedList($this->listId), $attachIds);

        $addedCount = count($attachIds);
        $this->closeAttachModal();
        session()->flash('success', $addedCount === 1 ? '1 contact was added to the list.' : sprintf('%d contacts were added to the list.', $addedCount));
    }

    public function removeContactFromList(int $contactId): void
    {
        $client = $this->clientProfile();
        $list = $this->ownedList($this->listId);
        $contact = EmailContact::query()
            ->where('company_id', $client->id)
            ->whereHas('emailLists', fn ($query) => $query
                ->where('lists.company_id', $client->id)
                ->where('lists.id', $list->id))
            ->findOrFail($contactId);

        $removedLabel = trim((string) ($contact->name ?: $contact->email ?: 'Contact'));

        app(ImportService::class)->removeContactFromList($list, $contact);

        unset($this->editingRows[(string) $contact->id]);

        if ($this->highlightContactId === $contact->id) {
            $this->highlightContactId = null;
        }

        $this->forgetContactMetadataCache();
        session()->flash('success', sprintf('%s was removed from this list. The contact still exists in the account.', $removedLabel));
    }

    public function render()
    {
        $client = $this->clientProfile();
        $list = $client->emailLists()
            ->withCount('campaigns')
            ->withCount([
                'contacts as contacts_count' => function ($query) use ($client): void {
                    $query->where('contacts.company_id', $client->id);
                    $this->applyContactEmailValidityScope($query, true, 'contacts.email');
                },
            ])
            ->findOrFail($this->listId);

        $columns = $this->contactColumns();
        $extraColumns = collect($columns)
            ->reject(fn (array $column): bool => in_array($column['key'], ['name', 'email'], true))
            ->values()
            ->all();
        $contactSheetSuggestions = $this->contactSuggestionsForColumns($extraColumns);
        $memberSearch = trim($this->memberSearch);
        $librarySearch = trim($this->librarySearch);

        $membersQuery = $list->contacts()
            ->where('contacts.company_id', $client->id)
            ->with(['emailLists' => fn ($query) => $query
                ->where('lists.company_id', $client->id)
                ->orderBy('name')]);
        $this->applyContactEmailValidityScope($membersQuery, true, 'contacts.email');

        $members = $membersQuery
            ->when($memberSearch !== '', function ($query) use ($memberSearch, $client): void {
                $like = '%'.$memberSearch.'%';
                $query->where(function ($innerQuery) use ($like, $client): void {
                    $innerQuery
                        ->where('contacts.name', 'like', $like)
                        ->orWhere('contacts.email', 'like', $like)
                        ->orWhere('contacts.extra_data', 'like', $like)
                        ->orWhereHas('emailLists', fn ($listQuery) => $listQuery
                            ->where('lists.company_id', $client->id)
                            ->where('lists.name', 'like', $like));
                });
            })
            ->orderByDesc('contacts.updated_at')
            ->orderByDesc('contacts.id')
            ->paginate(15, ['contacts.*'], 'membersPage');

        if ($this->mode === 'edit') {
            $this->syncEditingRows($members->getCollection(), $columns);
        } else {
            $this->syncEditingRows();
        }

        $availableContactsQuery = EmailContact::query()
            ->where('company_id', $client->id);
        $this->applyContactEmailValidityScope($availableContactsQuery, true);

        $availableContactsQuery
            ->whereDoesntHave('emailLists', fn ($query) => $query
                ->where('lists.company_id', $client->id)
                ->where('lists.id', $this->listId))
            ->when($librarySearch !== '', function ($query) use ($librarySearch): void {
                $like = '%'.$librarySearch.'%';
                $query->where(function ($innerQuery) use ($like): void {
                    $innerQuery
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('extra_data', 'like', $like);
                });
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        return view('livewire.client.email-list-workspace', [
            'pageMode' => 'workspace',
            'selectedList' => $list,
            'members' => $members,
            'extraColumns' => $extraColumns,
            'contactSheetSuggestions' => $contactSheetSuggestions,
            'highlightContactId' => $this->highlightContactId,
            'availableContacts' => (clone $availableContactsQuery)
                ->select(['id', 'name', 'email'])
                ->limit(40)
                ->get(),
            'stats' => [
                'members' => (int) ($list->contacts_count ?? 0),
                'campaigns' => (int) ($list->campaigns_count ?? 0),
                'available_contacts' => (int) (clone $availableContactsQuery)->count(),
            ],
        ]);
    }

    protected function hydrateListState(): void
    {
        $this->renameName = $this->ownedList($this->listId)->name;
    }

    protected function contactMetadataCacheKey(): string
    {
        return sprintf('client:%d:list-workspace-contact-metadata', $this->clientProfile()->id);
    }

    protected function forgetContactMetadataCache(): void
    {
        $this->contactMetadataCache = null;
        Cache::forget($this->contactMetadataCacheKey());
    }

    protected function contactMetadata(): array
    {
        if ($this->contactMetadataCache !== null) {
            return $this->contactMetadataCache;
        }

        $this->contactMetadataCache = Cache::remember(
            $this->contactMetadataCacheKey(),
            now()->addMinutes(10),
            fn (): array => $this->buildContactMetadata(),
        );

        return $this->contactMetadataCache;
    }

    protected function buildContactMetadata(): array
    {
        $clientId = $this->clientProfile()->id;
        $extraKeys = [];
        $suggestions = [
            'name' => [],
            'email' => [],
        ];
        $seenSuggestions = [
            'name' => [],
            'email' => [],
        ];

        foreach (EmailContact::query()
            ->where('company_id', $clientId)
            ->select(['id', 'name', 'email', 'extra_data', 'updated_at'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->cursor() as $contact) {
            $this->addContactSuggestionValue($suggestions, $seenSuggestions, 'name', (string) ($contact->name ?? ''));
            $this->addContactSuggestionValue($suggestions, $seenSuggestions, 'email', (string) ($contact->email ?? ''));

            foreach ((array) ($contact->extra_data ?? []) as $key => $value) {
                $columnKey = trim((string) $key);
                if ($columnKey === '' || in_array($columnKey, ['name', 'email'], true)) {
                    continue;
                }

                $extraKeys[$columnKey] = true;
                $suggestions[$columnKey] ??= [];
                $seenSuggestions[$columnKey] ??= [];
                $this->addContactSuggestionValue($suggestions, $seenSuggestions, $columnKey, (string) $value);
            }
        }

        $sortedExtraKeys = collect(array_keys($extraKeys))
            ->sort(fn (string $left, string $right): int => strnatcasecmp($left, $right))
            ->values()
            ->all();

        return [
            'columns' => array_merge([
                ['key' => 'name', 'label' => 'Names'],
                ['key' => 'email', 'label' => 'Email'],
            ], array_map(fn (string $key): array => [
                'key' => $key,
                'label' => Str::headline($key),
            ], $sortedExtraKeys)),
            'suggestions' => $suggestions,
        ];
    }

    protected function addContactSuggestionValue(array &$suggestions, array &$seenSuggestions, string $columnKey, string $value): void
    {
        if (count($suggestions[$columnKey] ?? []) >= 40) {
            return;
        }

        foreach ($this->valueParts($value) as $part) {
            $normalizedPart = strtolower($part);
            if ($normalizedPart === '' || isset($seenSuggestions[$columnKey][$normalizedPart])) {
                continue;
            }

            $seenSuggestions[$columnKey][$normalizedPart] = true;
            $suggestions[$columnKey][] = $part;

            if (count($suggestions[$columnKey]) >= 40) {
                break;
            }
        }
    }

    protected function contactColumns(): array
    {
        return (array) ($this->contactMetadata()['columns'] ?? [
            ['key' => 'name', 'label' => 'Names'],
            ['key' => 'email', 'label' => 'Email'],
        ]);
    }

    protected function contactSuggestionsForColumns(array $extraColumns): array
    {
        $metadataSuggestions = (array) ($this->contactMetadata()['suggestions'] ?? []);

        return collect($extraColumns)
            ->mapWithKeys(fn (array $column): array => [
                $column['key'] => array_values((array) ($metadataSuggestions[$column['key']] ?? [])),
            ])
            ->all();
    }

    protected function syncEditingRows(?Collection $contacts = null, ?array $columns = null): void
    {
        $this->syncContactEditingRows($contacts, $columns, preserveDraftRows: false, appendBlankDraftRow: false);
    }

}
