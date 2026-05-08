@php
    $extraColumns = collect($columns)
        ->reject(fn ($column) => in_array($column['key'], ['name', 'email'], true))
        ->values();
    $validContactsActive = ! $isInvalidContactsPage && $tableMode === 'view';
    $editContactsActive = $tableMode === 'edit';
    $invalidContactsActive = $isInvalidContactsPage;
@endphp

<div class="space-y-6">
    <div class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Contacts</p>
        <h1 class="font-display text-3xl font-bold text-slate-900">{{ $pageHeading }}</h1>
        @if ($pageDescription)
            <p class="max-w-3xl text-sm text-slate-500">{{ $pageDescription }}</p>
        @endif
    </div>

    @if (session('success'))
        <div class="rounded-[1.5rem] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-[1.5rem] border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-700 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

        <x-card>
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="grid gap-4 xl:w-full xl:max-w-4xl">
                    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_260px]">
                        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search names, email, list name, or any saved field" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
                        <select wire:model.live="listFilter" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
                            <option value="">All lists</option>
                            @foreach ($lists as $list)
                                <option value="{{ $list->id }}">{{ $list->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid gap-4 lg:grid-cols-2">
                        <select wire:model.live="columnFilter" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
                            <option value="">Filter column</option>
                            @foreach ($columnFilterOptions as $columnKey => $columnLabel)
                                <option value="{{ $columnKey }}">{{ $columnLabel }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="columnValueFilter" @disabled($columnFilter === '') class="w-full rounded-2xl border-blue-200 bg-blue-50/60 disabled:cursor-not-allowed disabled:opacity-50">
                            <option value="">{{ $columnFilter === '' ? 'Select column first' : 'All values' }}</option>
                            @foreach ($columnFilterValues as $filterValue)
                                <option value="{{ $filterValue }}">{{ $filterValue }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700">{{ number_format($contacts->total()) }} results</span>
                    @if ($normalizedSearch !== '')
                        <span class="rounded-full bg-white px-3 py-1 ring-1 ring-blue-100">Search: {{ $normalizedSearch }}</span>
                    @endif
                    @if ($selectedListLabel)
                        <span class="rounded-full bg-white px-3 py-1 ring-1 ring-blue-100">List: {{ $selectedListLabel }}</span>
                    @endif
                    @if ($selectedColumnLabel && $columnValueFilter !== '')
                        <span class="rounded-full bg-white px-3 py-1 ring-1 ring-blue-100">{{ $selectedColumnLabel }}: {{ $columnValueFilter }}</span>
                    @endif
                    <button wire:click="selectAllFilteredContacts" type="button" @disabled($stats['filtered_contacts'] === 0) class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900 disabled:cursor-not-allowed disabled:opacity-40">
                        Select all filtered
                    </button>
                </div>
            </div>


            <div class="mt-4 flex flex-wrap gap-2 text-xs font-semibold">
                @if ($isInvalidContactsPage)
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700 ring-1 ring-blue-100">Invalid rows: {{ number_format($stats['stored_rows']) }}</span>
                    <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Valid rows: {{ number_format($stats['valid_rows_total']) }}</span>
                @else
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700 ring-1 ring-blue-100">Unique emails: {{ number_format($stats['unique_emails']) }}</span>
                    <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Stored rows: {{ number_format($stats['stored_rows']) }}</span>
                @endif
                <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Lists: {{ number_format($stats['lists']) }}</span>
                <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Extra columns: {{ number_format($stats['columns']) }}</span>
            </div>

            @if ($selection['selected_contacts'] > 0)
                <div class="mt-5 flex flex-col gap-3 rounded-[1.5rem] border border-blue-100 bg-blue-50/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-700">
                        <span class="rounded-full bg-white px-3 py-1 text-blue-700 ring-1 ring-blue-100">{{ number_format($selection['selected_contacts']) }} selected</span>
                        <span class="text-slate-500">Choose what to do with the selected contacts.</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button wire:click="clearSelectedContacts" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">
                            Clear selection
                        </button>
                    </div>
                </div>
            @endif
        </x-card>
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('client.contacts') }}" class="relative inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-2.5 text-base font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600 {{ $validContactsActive ? 'ring-2 ring-blue-400 ring-offset-2 ring-offset-[#edf6ff]' : '' }}" @if($validContactsActive) aria-current="page" @endif>
                    Valid contacts
                    @if ($validContactsActive)
                        <span class="absolute -bottom-3 left-5 right-5 h-1 rounded-full bg-blue-500 shadow-sm shadow-blue-300"></span>
                    @endif
                </a>
                <button wire:click="setMode('edit')" type="button" class="relative rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-2.5 text-base font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600 {{ $editContactsActive ? 'ring-2 ring-blue-400 ring-offset-2 ring-offset-[#edf6ff]' : '' }}" @if($editContactsActive) aria-current="page" @endif>
                    Edit contacts
                    @if ($editContactsActive)
                        <span class="absolute -bottom-3 left-5 right-5 h-1 rounded-full bg-blue-500 shadow-sm shadow-blue-300"></span>
                    @endif
                </button>
                <a href="{{ route('client.contacts.invalid') }}" class="relative inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-rose-600 to-rose-500 px-5 py-2.5 text-base font-semibold text-white shadow-lg shadow-rose-200/70 transition hover:from-rose-700 hover:to-rose-600 {{ $invalidContactsActive ? 'ring-2 ring-blue-400 ring-offset-2 ring-offset-[#edf6ff]' : '' }}" @if($invalidContactsActive) aria-current="page" @endif>
                    <span>Invalid data</span>
                    <span class="rounded-full bg-white/80 px-2 py-0.5 text-xs font-semibold text-rose-600">{{ number_format($stats['invalid_rows_total']) }}</span>
                    @if ($invalidContactsActive)
                        <span class="absolute -bottom-3 left-5 right-5 h-1 rounded-full bg-blue-500 shadow-sm shadow-blue-300"></span>
                    @endif
                </a>
            </div>
            <div class="flex flex-wrap gap-3 lg:justify-end">
                <a href="{{ route('client.contacts.create') }}" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">Add contact</a>
                <a href="{{ route($isInvalidContactsPage ? 'client.contacts.invalid' : 'client.contacts', ['modal' => 'upload']) }}" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">Upload contacts</a>
                <button wire:click.prevent="openCreateListModal('selected')" type="button" @disabled($selection['selected_contacts'] === 0) class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600 disabled:cursor-not-allowed disabled:opacity-40">Create list</button>
                <button wire:click.prevent="confirmDeleteSelectedContacts" type="button" @disabled($selection['selected_contacts'] === 0) class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-rose-600 to-rose-500 px-4 py-2 text-sm font-semibold text-white transition hover:from-rose-700 hover:to-rose-600 disabled:cursor-not-allowed disabled:opacity-40">Delete selected</button>
            </div>
        </div>

        @if ($tableMode === 'view')
            @if ($contacts->isEmpty())
                <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                    {{ $isInvalidContactsPage ? 'No invalid contact rows found for the current filter.' : 'No contacts found for the current filter.' }}
                </div>
            @else
                <div>
                <x-table>
                        <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-blue-100 text-sm">
                            <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="sticky left-0 z-20 w-16 bg-blue-50/80 px-4 py-3 font-semibold">
                                        <input wire:click="toggleFilteredSelection" type="checkbox" @checked($selection['all_filtered_selected']) @disabled($selection['filtered_contacts'] === 0) class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Select all filtered contacts">
                                    </th>
                                    <th class="w-[14rem] min-w-[14rem] px-4 py-3 font-semibold">Names</th>
                                    <th class="w-[16rem] min-w-[16rem] px-4 py-3 font-semibold">Email</th>
                                    @foreach ($extraColumns as $column)
                                        <th class="group w-[12rem] min-w-[12rem] px-4 py-3 font-semibold">
                                            <span class="flex items-center gap-2">
                                                <span>{{ $column['label'] }}</span>
                                                <button wire:click="removeContactSheetColumn('{{ $column['key'] }}')" data-confirm="Delete the {{ $column['label'] }} column and all values stored under it?" type="button" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-rose-200 bg-white text-base font-bold leading-none text-rose-600 opacity-0 transition hover:border-rose-300 hover:bg-rose-50 group-hover:opacity-100 focus:opacity-100" title="Delete {{ $column['label'] }} column" aria-label="Delete {{ $column['label'] }} column">
                                                    &times;
                                                </button>
                                            </span>
                                        </th>
                                    @endforeach
                                    <th class="w-56 min-w-[14rem] px-4 py-3 font-semibold">Lists</th>
                                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 bg-white/90">
                                @foreach ($contacts as $contact)
                                    @php
                                        $nameParts = collect(preg_split('/\s*\/\s*/', (string) ($contact->name ?? '')) ?: [])
                                            ->map(fn ($value) => trim((string) $value))
                                            ->filter()
                                            ->values();
                                        $contactLists = $contact->emailLists->values();
                                        $visibleContactLists = $contactLists->take(2);
                                        $hiddenContactLists = $contactLists->slice(2)->values();
                                        $hiddenListNames = $hiddenContactLists->pluck('name')->join(', ');
                                        $isHighlighted = $highlightContactId === $contact->id;
                                    @endphp
                                    <tr id="contact-row-{{ $contact->id }}" wire:key="contact-view-row-{{ $contact->id }}" tabindex="-1" class="{{ $isHighlighted ? 'bg-amber-50/70' : '' }}">
                                        <td class="sticky left-0 z-10 bg-white px-4 py-4 align-top text-slate-700">
                                            <input wire:model.live="selectedContactIds" type="checkbox" value="{{ $contact->id }}" class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-800">
                                            @if ($nameParts->isEmpty())
                                                <span>-</span>
                                            @else
                                                <div class="flex max-h-[7.5rem] flex-wrap gap-2 overflow-y-auto pr-1 [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-blue-200 [&::-webkit-scrollbar-track]:bg-transparent">
                                                    @foreach ($nameParts as $namePart)
                                                        <span class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">{{ $namePart }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            @if ($contact->email)
                                                <p class="max-h-[7.5rem] overflow-y-auto break-words pr-1 leading-6 [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-blue-200 [&::-webkit-scrollbar-track]:bg-transparent">{{ $contact->email }}</p>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        @foreach ($extraColumns as $column)
                                            @php
                                                $parts = collect(preg_split('/\s*\/\s*/', (string) data_get($contact->extra_data ?? [], $column['key'], '')) ?: [])
                                                    ->map(fn ($value) => trim((string) $value))
                                                    ->filter()
                                                    ->values();
                                            @endphp
                                            <td class="px-4 py-4 align-top text-slate-700">
                                                @if ($parts->isEmpty())
                                                    <span>-</span>
                                                @elseif ($parts->count() === 1)
                                                    <p class="max-h-[7.5rem] overflow-y-auto break-words pr-1 leading-6 [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-blue-200 [&::-webkit-scrollbar-track]:bg-transparent">{{ $parts->first() }}</p>
                                                @else
                                                    <div class="flex max-h-[7.5rem] flex-wrap gap-2 overflow-y-auto pr-1 [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-blue-200 [&::-webkit-scrollbar-track]:bg-transparent">
                                                        @foreach ($parts as $part)
                                                            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-blue-100">{{ $part }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="w-56 min-w-[14rem] max-w-[14rem] px-4 py-4 align-top">
                                            @if ($contactLists->isEmpty())
                                                <span class="text-slate-500">-</span>
                                            @else
                                                <div class="flex max-w-[12rem] flex-wrap gap-2">
                                                    @foreach ($visibleContactLists as $list)
                                                        <a href="{{ route('client.lists.workspace', ['list' => $list->id, 'mode' => 'view']) }}" class="inline-flex max-w-full truncate rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-100 transition hover:bg-blue-100">{{ $list->name }}</a>
                                                    @endforeach
                                                    @if ($hiddenContactLists->isNotEmpty())
                                                        <span title="{{ $hiddenListNames }}" class="inline-flex cursor-help rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-blue-100 transition hover:bg-blue-50">+{{ $hiddenContactLists->count() }} more</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 align-top text-right">
                                            <div class="flex justify-end gap-2">
                                                @if ($isInvalidContactsPage && in_array((int) $contact->id, $invalidReadyContactIds, true))
                                                    <button wire:click="promoteInvalidContact({{ $contact->id }})" data-confirm="Move this invalid contact back to active contacts?" type="button" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-3 py-2 text-xs font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">
                                                        Add
                                                    </button>
                                                @endif
                                                <button wire:click="openEditModal({{ $contact->id }})" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-blue-200 bg-white text-blue-700 transition hover:border-blue-400 hover:text-blue-900" title="Edit" aria-label="Edit">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                    </svg>
                                                </button>
                                                <button wire:click="confirmDeleteContact({{ $contact->id }})" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-600 transition hover:border-rose-400 hover:text-rose-700" title="Delete" aria-label="Delete">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 7.5V6a2.25 2.25 0 012.25-2.25h0A2.25 2.25 0 0114.25 6v1.5m-6 0v10.125A2.625 2.625 0 0010.875 20.25h2.25a2.625 2.625 0 002.625-2.625V7.5M9.75 10.5v6m4.5-6v6" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                </x-table>

                <div class="mt-4">{{ $contacts->links() }}</div>
                </div>
            @endif
        @endif

        @if ($tableMode === 'edit')
            <x-card>
                @if ($contacts->isEmpty())
                    <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                        No contacts found for the current filter.
                    </div>
                @else
                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-xs">
                            <p wire:loading.delay wire:target="editingRows,saveEditingRows" class="font-semibold text-blue-700">Saving changes...</p>
                            <p wire:loading.remove.delay wire:target="editingRows,saveEditingRows" class="text-slate-500">Changes save when the field loses focus.</p>
                        </div>
                        <button wire:click.prevent="saveEditingRows" type="button" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">
                            Save rows
                        </button>
                    </div>

                    @error('editingRows')
                        <p class="mb-4 text-sm text-rose-600">{{ $message }}</p>
                    @enderror

                    <x-table>
                        <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-blue-100 text-sm">
                            <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="sticky left-0 z-20 w-16 bg-blue-50/80 px-4 py-3 font-semibold">
                                        <input wire:click="toggleFilteredSelection" type="checkbox" @checked($selection['all_filtered_selected']) @disabled($selection['filtered_contacts'] === 0) class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Select all filtered contacts">
                                    </th>
                                    <th class="px-4 py-3 font-semibold">#</th>
                                    <th class="w-[14rem] min-w-[14rem] px-4 py-3 font-semibold">Names</th>
                                    <th class="w-[16rem] min-w-[16rem] px-4 py-3 font-semibold">Email</th>
                                    @foreach ($extraColumns as $column)
                                        <th class="group w-[12rem] min-w-[12rem] px-4 py-3 font-semibold">
                                            <span class="flex items-center gap-2">
                                                <span>{{ $column['label'] }}</span>
                                                <button wire:click="removeContactSheetColumn('{{ $column['key'] }}')" data-confirm="Delete the {{ $column['label'] }} column and all values stored under it?" type="button" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-rose-200 bg-white text-base font-bold leading-none text-rose-600 opacity-0 transition hover:border-rose-300 hover:bg-rose-50 group-hover:opacity-100 focus:opacity-100" title="Delete {{ $column['label'] }} column" aria-label="Delete {{ $column['label'] }} column">
                                                    &times;
                                                </button>
                                            </span>
                                        </th>
                                    @endforeach
                                    <th class="w-56 min-w-[14rem] px-4 py-3 font-semibold">Lists</th>
                                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 bg-white/90">
                                @foreach ($contacts as $contact)
                                    @php
                                        $contactLists = $contact->emailLists->values();
                                        $visibleContactLists = $contactLists->take(2);
                                        $hiddenContactLists = $contactLists->slice(2)->values();
                                        $hiddenListNames = $hiddenContactLists->pluck('name')->join(', ');
                                    @endphp
                                    <tr id="contact-row-{{ $contact->id }}" wire:key="contact-edit-row-{{ $contact->id }}" tabindex="-1" class="{{ $highlightContactId === $contact->id ? 'bg-amber-50/70' : '' }}">
                                        <td class="sticky left-0 z-10 bg-white px-4 py-4 align-top text-slate-700">
                                            <input wire:model.live="selectedContactIds" type="checkbox" value="{{ $contact->id }}" class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            <span class="font-semibold">{{ (($contacts->currentPage() - 1) * $contacts->perPage()) + $loop->iteration }}</span>
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            <input wire:model.blur="editingRows.{{ $contact->id }}.name" type="text" value="{{ $editingRows[$contact->id]['name'] ?? '' }}" class="w-full min-w-[14rem] rounded-2xl border-blue-200 bg-blue-50/60 px-4 text-sm" placeholder="Enter names">
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            <input wire:model.blur="editingRows.{{ $contact->id }}.email" type="email" value="{{ $editingRows[$contact->id]['email'] ?? '' }}" class="w-full min-w-[16rem] rounded-2xl border-blue-200 bg-blue-50/60 px-4 text-sm" placeholder="Enter email">
                                        </td>
                                        @foreach ($extraColumns as $column)
                                            <td class="px-4 py-4 align-top text-slate-700">
                                                <input wire:model.blur="editingRows.{{ $contact->id }}.{{ $column['key'] }}" type="text" value="{{ $editingRows[$contact->id][$column['key']] ?? '' }}" list="inline-contact-values-{{ $column['key'] }}" class="w-full min-w-[12rem] rounded-2xl border-blue-200 bg-blue-50/60 px-4 text-sm" placeholder="Enter value">
                                            </td>
                                        @endforeach
                                        <td class="w-56 min-w-[14rem] max-w-[14rem] px-4 py-4 align-top text-slate-700">
                                            @if ($contactLists->isEmpty())
                                                <span class="text-slate-500">-</span>
                                            @else
                                                <div class="flex max-w-[12rem] flex-wrap gap-2">
                                                    @foreach ($visibleContactLists as $list)
                                                        <a href="{{ route('client.lists.workspace', ['list' => $list->id, 'mode' => 'view']) }}" class="inline-flex max-w-full truncate rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-100 transition hover:bg-blue-100">{{ $list->name }}</a>
                                                    @endforeach
                                                    @if ($hiddenContactLists->isNotEmpty())
                                                        <span title="{{ $hiddenListNames }}" class="inline-flex cursor-help rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-blue-100 transition hover:bg-blue-50">+{{ $hiddenContactLists->count() }} more</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 align-top text-right">
                                            <div class="flex justify-end gap-2">
                                                @if ($isInvalidContactsPage && in_array((int) $contact->id, $invalidReadyContactIds, true))
                                                    <button wire:click="promoteInvalidContact({{ $contact->id }})" data-confirm="Move this invalid contact back to active contacts?" type="button" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-3 py-2 text-xs font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">
                                                        Add
                                                    </button>
                                                @endif
                                                <button wire:click="openEditModal({{ $contact->id }})" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-blue-200 bg-white text-blue-700 transition hover:border-blue-400 hover:text-blue-900" title="Edit" aria-label="Edit">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                    </svg>
                                                </button>
                                                <button wire:click="saveExistingRow({{ $contact->id }})" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-emerald-200 bg-white text-emerald-600 transition hover:border-emerald-400 hover:text-emerald-700" title="Save row" aria-label="Save row">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                    </svg>
                                                </button>
                                                <button wire:click="confirmDeleteContact({{ $contact->id }})" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-600 transition hover:border-rose-400 hover:text-rose-700" title="Delete" aria-label="Delete">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 7.5V6a2.25 2.25 0 012.25-2.25h0A2.25 2.25 0 0114.25 6v1.5m-6 0v10.125A2.625 2.625 0 0010.875 20.25h2.25a2.625 2.625 0 002.625-2.625V7.5M9.75 10.5v6m4.5-6v6" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </x-table>

                    <div class="mt-4">{{ $contacts->links() }}</div>
                @endif
            </x-card>
        @endif

    @if ($tableMode === 'edit')
        @foreach ($extraColumns as $column)
            @php
                $values = collect($contactSheetSuggestions[$column['key']] ?? [])
                    ->prepend('null')
                    ->unique()
                    ->values();
            @endphp
            <datalist id="inline-contact-values-{{ $column['key'] }}">
                @foreach ($values as $value)
                    <option value="{{ $value }}"></option>
                @endforeach
            </datalist>
        @endforeach
    @endif

    @if ($showContactModal)
        @php
            $isEditContactModal = $contactModalMode === 'edit';
            $modalRows = $isEditContactModal
                ? collect($contactSheetRows)
                    ->filter(fn ($row) => (int) ($row['contact_id'] ?? 0) > 0 || collect($contactSheetColumns)->contains(fn ($column) => trim((string) ($row[$column['key']] ?? '')) !== ''))
                    ->all()
                : $contactSheetRows;
            $modalColumns = $contactSheetColumns;
            $modalMovableRowCount = max(1, $isEditContactModal ? count($modalRows) : (int) ($contactSheetSelection['available_rows'] ?? 0));
            $modalColumnCount = count($modalColumns);
        @endphp

        <x-client.email-list-dialog eyebrow="Contacts" :title="$isEditContactModal ? 'Edit contact' : 'Add data row'" :description="$isEditContactModal ? null : 'All columns are available here. Rows auto-save while you type, the last blank row is created automatically, and column suggestions only show unique saved values.'" close-action="closeContactModal" :max-width="$isEditContactModal ? 'max-w-[800px]' : 'max-w-[700px]'" :panel-class="$isEditContactModal ? 'flex max-h-[600px] flex-col' : 'flex h-[500px] max-h-[calc(100vh-2rem)] flex-col'" body-class="min-h-0 flex-1 overflow-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden pr-1">
            <div class="space-y-5">
                @unless ($isEditContactModal)
                    <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                        <div class="flex flex-wrap gap-3">
                            <button wire:click="addContactSheetRow" data-confirm="Add a new contact row?" type="button" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">
                                New row
                            </button>
                            <button wire:click="deleteSelectedContactSheetRows" data-confirm="Delete the selected sheet rows?" type="button" @disabled($contactSheetSelection['selected_rows'] === 0) class="inline-flex items-center justify-center rounded-full bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-40">
                                Delete selected rows
                            </button>
                            <button wire:click="exportContactSheet" type="button" class="inline-flex items-center justify-center rounded-full border border-cyan-200 bg-cyan-50 px-4 py-2 text-sm font-semibold text-cyan-700 transition hover:border-cyan-300 hover:bg-cyan-100">
                                Excel export
                            </button>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input wire:model.live.debounce.300ms="newContactSheetColumn" wire:keydown.enter.prevent="addContactSheetColumn" type="text" placeholder="New column name" class="w-full rounded-2xl border-blue-200 bg-blue-50/60 sm:w-56">
                            <button wire:click="addContactSheetColumn" data-confirm="Add a new column to this contact sheet?" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">
                                Add column
                            </button>
                        </div>
                    </div>

                    @error('newContactSheetColumn')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                @endunless

                @unless ($isEditContactModal)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-[1.25rem] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-slate-600">
                        <span>Click Move for popup positioning. Click and hold Move to drag and drop while auto-save stays active.</span>
                        <span wire:loading.delay wire:target="contactSheetRows,selectedListIds,addContactSheetColumn,removeContactSheetColumn,moveContactSheetRow,moveContactSheetColumn,deleteSelectedContactSheetRows,deleteContactSheetRow,addContactSheetRow,createContactSheetList" class="font-semibold text-blue-700">Auto-saving changes...</span>
                        <span wire:loading.remove.delay wire:target="contactSheetRows,selectedListIds,addContactSheetColumn,removeContactSheetColumn,moveContactSheetRow,moveContactSheetColumn,deleteSelectedContactSheetRows,deleteContactSheetRow,addContactSheetRow,createContactSheetList" class="text-slate-500">Auto-save is active.</span>
                    </div>
                @endunless

                @error('contactSheetRow')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror


                <div class="overflow-auto rounded-[1.5rem] border border-blue-100 bg-white/90 [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50/80 text-left text-slate-500">
                            <tr>
                                @unless ($isEditContactModal)
                                    <th class="w-14 px-4 py-3 font-semibold">
                                        <input wire:click="toggleAllContactSheetRows" type="checkbox" @checked($contactSheetSelection['all_rows_selected']) @disabled($contactSheetSelection['available_rows'] === 0) class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Select all sheet rows">
                                    </th>
                                    <th class="w-16 px-4 py-3 font-semibold">#</th>
                                @endunless
                                @foreach ($modalColumns as $column)
                                    <th class="px-4 py-3 font-semibold"
                                        @unless ($isEditContactModal)
                                            ondragover="window.emailContactSheetMoveUi.over(event, 'column')"
                                            ondrop="window.emailContactSheetMoveUi.drop(event, 'column', {{ $loop->iteration }})"
                                        @endunless
                                    >
                                        <div class="flex items-center gap-2 whitespace-nowrap">
                                            <span>{{ $column['label'] }}</span>
                                            @if (! $isEditContactModal && $modalColumnCount > 1)
                                                <button
                                                    onclick="window.emailContactSheetMoveUi.click(event, 'column', '{{ $column['key'] }}', {{ $modalColumnCount }})"
                                                    type="button"
                                                    draggable="true"
                                                    ondragstart="window.emailContactSheetMoveUi.start(event, 'column', '{{ $column['key'] }}')"
                                                    ondragend="window.emailContactSheetMoveUi.end()"
                                                    class="inline-flex cursor-grab items-center justify-center rounded-full border border-blue-200 bg-white px-2.5 py-1 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900 active:cursor-grabbing"
                                                >
                                                    Move
                                                </button>
                                            @endif
                                            @if (! $isEditContactModal && ! in_array($column['key'], ['name', 'email'], true))
                                                <button wire:click="removeContactSheetColumn('{{ $column['key'] }}')" data-confirm="Remove this column?" type="button" class="inline-flex h-6 w-6 items-center justify-center rounded-full text-rose-500 transition hover:bg-rose-50 hover:text-rose-700" title="Remove column" aria-label="Remove {{ $column['label'] }} column">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </th>
                                @endforeach
                                @unless ($isEditContactModal)
                                    <th class="w-44 px-4 py-3 font-semibold text-right">Actions</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white/90">
                            @forelse ($modalRows as $rowKey => $row)
                                @php
                                    $rowHasData = collect($modalColumns)->contains(fn ($column) => trim((string) ($row[$column['key']] ?? '')) !== '');
                                    $rowIsSelectable = $rowHasData || ! empty($row['contact_id']);
                                @endphp
                                <tr wire:key="contact-sheet-row-{{ $rowKey }}" class="{{ $rowIsSelectable ? 'bg-white' : 'bg-blue-50/30' }}"
                                    @if (! $isEditContactModal && $rowIsSelectable)
                                        ondragover="window.emailContactSheetMoveUi.over(event, 'row')"
                                        ondrop="window.emailContactSheetMoveUi.drop(event, 'row', {{ min($loop->iteration, $modalMovableRowCount) }})"
                                    @endif
                                >
                                    @unless ($isEditContactModal)
                                        <td class="px-4 py-4 align-top">
                                            <input wire:model.live="selectedContactSheetRowIds" type="checkbox" value="{{ $rowKey }}" @disabled(! $rowIsSelectable) class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-40">
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            <span class="font-semibold">{{ $loop->iteration }}</span>
                                        </td>
                                    @endunless
                                    @foreach ($modalColumns as $column)
                                        <td class="px-4 py-4 align-top">
                                            <input
                                                wire:model.live.debounce.800ms="contactSheetRows.{{ $rowKey }}.{{ $column['key'] }}"
                                                onkeydown="if (event.key === 'Enter') { event.preventDefault(); }"
                                                type="{{ $column['key'] === 'email' ? 'email' : 'text' }}"
                                                @if (! in_array($column['key'], ['name', 'email'], true))
                                                    list="contact-sheet-values-{{ $column['key'] }}"
                                                @endif
                                                placeholder="{{ $isEditContactModal ? 'null' : $column['label'] }}"
                                                class="w-full {{ $isEditContactModal ? 'h-14 min-w-[14rem] px-4 text-base' : 'min-w-[10rem] text-sm' }} rounded-2xl border-blue-200 bg-blue-50/60"
                                            >
                                        </td>
                                    @endforeach
                                    @unless ($isEditContactModal)
                                        <td class="px-4 py-4 align-top text-right">
                                            @if ($rowIsSelectable)
                                                <div class="flex justify-end gap-2">
                                                    @if ($modalMovableRowCount > 1)
                                                        <button
                                                            onclick="window.emailContactSheetMoveUi.click(event, 'row', '{{ $rowKey }}', {{ $modalMovableRowCount }})"
                                                            type="button"
                                                            draggable="true"
                                                            ondragstart="window.emailContactSheetMoveUi.start(event, 'row', '{{ $rowKey }}')"
                                                            ondragend="window.emailContactSheetMoveUi.end()"
                                                            class="inline-flex cursor-grab items-center justify-center rounded-full border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900 active:cursor-grabbing"
                                                        >
                                                            Move
                                                        </button>
                                                    @endif
                                                    <button wire:click="deleteContactSheetRow('{{ $rowKey }}')" data-confirm="Delete this row?" type="button" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:border-rose-400 hover:text-rose-700">
                                                        Delete
                                                    </button>
                                                </div>
                                            @else
                                                <span class="text-xs text-slate-400">Blank row</span>
                                            @endif
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($modalColumns) + ($isEditContactModal ? 0 : 3) }}" class="px-4 py-10 text-center text-slate-500">
                                        No contact values are available in this popup.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($isEditContactModal)
                    <div class="rounded-[1.25rem] border border-blue-100 bg-white/95 p-4 space-y-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Lists</p>
                        </div>

                        @if ($lists->isEmpty())
                            <div class="text-sm text-slate-500">No lists are available yet.</div>
                        @else
                            <div class="max-h-48 overflow-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    @foreach ($lists as $list)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-[1rem] border border-blue-100 bg-blue-50/40 px-4 py-3 transition hover:border-blue-300 hover:bg-blue-50/80">
                                            <input wire:model.live="selectedListIds" type="checkbox" value="{{ $list->id }}" class="mt-0.5 h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-slate-700">{{ $list->name }}</span>
                                                <span class="block text-xs text-slate-500">{{ number_format($list->contacts_count) }} contacts</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="flex justify-end">
                            <button wire:click="saveEditContactModal" data-confirm="Save changes to this contact?" type="button" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">
                                Save contact
                            </button>
                        </div>
                    </div>
                @endif

                @foreach ($modalColumns as $column)
                    @continue(in_array($column['key'], ['name', 'email'], true))
                    @php
                        $values = collect($contactSheetSuggestions[$column['key']] ?? [])
                            ->prepend('null')
                            ->unique()
                            ->values();
                    @endphp
                    <datalist id="contact-sheet-values-{{ $column['key'] }}">
                        @foreach ($values as $value)
                            <option value="{{ $value }}"></option>
                        @endforeach
                    </datalist>
                @endforeach
            </div>
        </x-client.email-list-dialog>

        @include('livewire.client.partials.contact-sheet-move-script')
    @endif
    @if ($showUploadModal)
        <x-client.email-list-dialog eyebrow="Upload Contacts" title="Upload contacts" close-action="closeUploadModal">
            <form wire:submit="saveUploadedContacts" data-confirm="Import these contacts?" class="space-y-5">
                <div>
                    <input wire:model.live="upload" type="file" accept=".csv,.txt,.xls,.xlsx" class="mt-2 w-full rounded-[1.5rem] border border-dashed border-blue-300 bg-gradient-to-br from-blue-50 to-cyan-50 p-4">
                    @error('upload') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Existing lists</label>
                    <div class="mt-3 max-h-56 overflow-y-auto pr-1 [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                        @if ($lists->isEmpty())
                            <div class="rounded-[1.25rem] border border-dashed border-blue-200 bg-blue-50/60 px-4 py-6 text-sm text-slate-500">
                                No lists exist yet. Create a new list below if you want to save the uploaded contacts into a list.
                            </div>
                        @else
                            <div class="grid gap-3 md:grid-cols-2">
                                @foreach ($lists as $list)
                                    <label class="flex items-start gap-3 rounded-[1.25rem] border border-blue-100 bg-blue-50/60 px-4 py-4 text-sm text-slate-700 transition hover:border-blue-300">
                                        <input wire:model.live="uploadSelectedListIds" type="checkbox" value="{{ $list->id }}" class="mt-1 h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                        <span>
                                            <span class="block font-semibold text-slate-900">{{ $list->name }}</span>
                                            <span class="mt-1 block text-xs text-slate-500">{{ number_format($list->contacts_count) }} contacts</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @error('uploadSelectedListIds') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    @error('uploadSelectedListIds.*') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">New list name</label>
                    <input wire:model.live="uploadListName" type="text" placeholder="Optional new list name" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                    @error('uploadListName') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-button type="submit">Import contacts</x-button>
                    <button wire:click="closeUploadModal" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">Cancel</button>
                </div>
            </form>
        </x-client.email-list-dialog>
    @endif

    @if ($showCreateListModal)
        <x-client.email-list-dialog eyebrow="Add To List" title="Add selected contacts to lists" close-action="closeCreateListModal">
            <form wire:submit="createList" class="space-y-5">
                <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/60 px-4 py-4">
                    <div class="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-700">
                        <span class="rounded-full bg-white px-3 py-1 text-blue-700 ring-1 ring-blue-100">{{ number_format($selection['selected_contacts']) }} selected</span>
                        <span class="text-slate-500">Save to add these contacts to the checked lists.</span>
                    </div>
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700">Existing lists</label>
                    <div class="mt-3 max-h-64 overflow-y-auto pr-1 [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                        @if ($lists->isEmpty())
                            <div class="rounded-[1.25rem] border border-dashed border-blue-200 bg-blue-50/60 px-4 py-6 text-sm text-slate-500">
                                No lists exist yet. Create a new list below and save.
                            </div>
                        @else
                            <div class="grid gap-3 md:grid-cols-2">
                                @foreach ($lists as $list)
                                    <label class="flex items-start gap-3 rounded-[1.25rem] border border-blue-100 bg-blue-50/60 px-4 py-4 text-sm text-slate-700 transition hover:border-blue-300">
                                        <input wire:model.live="selectedCreateListIds" type="checkbox" value="{{ $list->id }}" class="mt-1 h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                        <span>
                                            <span class="block font-semibold text-slate-900">{{ $list->name }}</span>
                                            <span class="mt-1 block text-xs text-slate-500">{{ number_format($list->contacts_count) }} contacts</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @error('selectedCreateListIds') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    @error('selectedCreateListIds.*') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    @error('createListAction') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700">New list name</label>
                    <input wire:model.live="newListName" type="text" placeholder="Optional new list name" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                    @error('newListName') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="createList">Save</x-button>
                    <button wire:click="closeCreateListModal" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">Cancel</button>
                </div>
            </form>
        </x-client.email-list-dialog>
    @endif

    @if ($highlightContactId)
        @script
            <script>
                requestAnimationFrame(() => {
                    const row = document.getElementById('contact-row-{{ $highlightContactId }}');
                    const url = new URL(window.location.href);

                    if (row) {
                        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        row.focus({ preventScroll: true });
                    }

                    url.searchParams.delete('highlight');
                    window.history.replaceState({}, '', url);

                    setTimeout(() => {
                        $wire.clearHighlight();
                    }, 1800);
                });
            </script>
        @endscript
    @endif

    @if ($showDeleteModal)
        <x-client.email-list-dialog eyebrow="Delete Contact" :title="$deletingSelection ? 'Delete selected contacts?' : 'Delete this contact?'" :description="$deletingSelection ? 'This deletes the selected account contacts and removes them from every attached list.' : 'This deletes the actual account contact and removes it from every attached list.'" close-action="closeDeleteModal">
            <div class="space-y-5">
                <div class="rounded-[1.25rem] border border-rose-100 bg-rose-50/70 px-4 py-4 text-sm text-rose-700">
                    @if ($deletingSelection)
                        <p class="font-semibold">{{ number_format($deletingContactsCount) }} selected contacts</p>
                        <p class="mt-2">This action removes the selected contact records from the account.</p>
                    @else
                        <p class="font-semibold">{{ $deletingContactLabel }}</p>
                        <p class="mt-2">This action removes the real contact record from the account.</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-3">
                    <button wire:click="deleteContact" type="button" class="inline-flex items-center justify-center rounded-full bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-700">{{ $deletingSelection ? 'Delete selected' : 'Delete contact' }}</button>
                    <button wire:click="closeDeleteModal" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">Cancel</button>
                </div>
            </div>
        </x-client.email-list-dialog>
    @endif
</div>











