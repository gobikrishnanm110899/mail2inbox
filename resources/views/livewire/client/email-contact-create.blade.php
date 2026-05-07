@php
    $sheetPage = array_merge([
        'single_row' => false,
        'title' => 'Add data row',
        'description' => null,
        'back_url' => route('client.contacts'),
        'back_label' => 'Back to contacts',
        'cancel_label' => 'Cancel',
        'submit_label' => 'Save rows',
        'show_bulk_actions' => true,
    ], $sheetPage ?? []);
    $movableRowCount = max(1, (int) ($contactSheetSelection['available_rows'] ?? 0));
    $columnCount = count($contactSheetColumns);
@endphp

<div class="space-y-6">
    <div class="space-y-2">
        <a href="{{ $sheetPage['back_url'] }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 transition hover:text-blue-900">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            {{ $sheetPage['back_label'] }}
        </a>
        @if ($sheetPage['single_row'])
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Contacts</p>
            <h1 class="font-display text-3xl font-bold text-slate-900">{{ $sheetPage['title'] }}</h1>
        @endif
        @if (filled($sheetPage['description']))
            <p class="max-w-3xl text-sm text-slate-500">{{ $sheetPage['description'] }}</p>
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
        <form id="contact-create-form" wire:submit="saveCreateContactRow" data-confirm="Save this contact data?" class="space-y-5">
            <div class="flex justify-end">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input wire:model.live.debounce.300ms="newContactSheetColumn" wire:keydown.enter.prevent="addContactSheetColumn" type="text" placeholder="New column name" class="w-full rounded-2xl border-blue-200 bg-blue-50/60 sm:w-56">
                    <button wire:click="addContactSheetColumn" data-confirm="Add a new column to this contact sheet?" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">
                        Add column
                    </button>
                </div>
            </div>

            @error('contactSheetRow')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror

            @error('newContactSheetColumn')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center justify-end gap-3 rounded-[1.25rem] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-slate-600">
                <span wire:loading.delay wire:target="saveCreateContactRow,contactSheetRows,selectedListIds,addContactSheetColumn,removeContactSheetColumn,moveContactSheetRow,moveContactSheetColumn,deleteSelectedContactSheetRows,deleteContactSheetRow,addContactSheetRow,createContactSheetList" class="font-semibold text-blue-700">Updating sheet...</span>
                <span wire:loading.remove.delay wire:target="saveCreateContactRow,contactSheetRows,selectedListIds,addContactSheetColumn,removeContactSheetColumn,moveContactSheetRow,moveContactSheetColumn,deleteSelectedContactSheetRows,deleteContactSheetRow,addContactSheetRow,createContactSheetList" class="text-slate-500">{{ $sheetPage['single_row'] ? '1 row ready to update.' : number_format($contactSheetSelection['available_rows']).' row(s) ready.' }}</span>
            </div>

            <div class="overflow-auto rounded-[1.5rem] border border-blue-100 bg-white/90 [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                <table class="min-w-full divide-y divide-blue-100 text-sm">
                    <thead class="bg-blue-50/80 text-left text-slate-500">
                        <tr>
                            @unless ($sheetPage['single_row'])
                                <th class="w-14 px-4 py-3 font-semibold">
                                    <input wire:click="toggleAllContactSheetRows" type="checkbox" @checked($contactSheetSelection['all_rows_selected']) @disabled($contactSheetSelection['available_rows'] === 0) class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Select all sheet rows">
                                </th>
                                <th class="w-16 px-4 py-3 font-semibold">#</th>
                            @endunless
                            @foreach ($contactSheetColumns as $column)
                                <th class="px-4 py-3 font-semibold"
                                    @unless ($sheetPage['single_row'])
                                        ondragover="window.emailContactSheetMoveUi.over(event, 'column')"
                                        ondrop="window.emailContactSheetMoveUi.drop(event, 'column', {{ $loop->iteration }})"
                                    @endunless
                                >
                                    <div class="flex items-center gap-2 whitespace-nowrap">
                                        <span>{{ $column['label'] }}</span>
                                        @if ($columnCount > 1)
                                            <button
                                                onclick="window.emailContactSheetMoveUi.click(event, 'column', '{{ $column['key'] }}', {{ $columnCount }})"
                                                type="button"
                                                draggable="true"
                                                ondragstart="window.emailContactSheetMoveUi.start(event, 'column', '{{ $column['key'] }}')"
                                                ondragend="window.emailContactSheetMoveUi.end()"
                                                class="inline-flex cursor-grab items-center justify-center rounded-full border border-blue-200 bg-white px-2.5 py-1 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900 active:cursor-grabbing"
                                            >
                                                Move
                                            </button>
                                        @endif
                                        @if (! in_array($column['key'], ['name', 'email'], true))
                                            <button wire:click="removeContactSheetColumn('{{ $column['key'] }}')" data-confirm="Remove this column?" type="button" class="inline-flex h-6 w-6 items-center justify-center rounded-full text-rose-500 transition hover:bg-rose-50 hover:text-rose-700" title="Remove column" aria-label="Remove {{ $column['label'] }} column">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </th>
                            @endforeach
                            @unless ($sheetPage['single_row'])
                                <th class="w-44 px-4 py-3 font-semibold text-right">Actions</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white/90">
                        @foreach ($contactSheetRows as $rowKey => $row)
                            @php
                                $rowHasData = collect($contactSheetColumns)->contains(fn ($column) => trim((string) ($row[$column['key']] ?? '')) !== '');
                                $rowIsSelectable = $rowHasData || ! empty($row['contact_id']);
                            @endphp
                            <tr wire:key="contact-create-row-{{ $rowKey }}" class="{{ $rowIsSelectable ? 'bg-white' : 'bg-blue-50/30' }}"
                                @if (! $sheetPage['single_row'] && $rowIsSelectable)
                                    ondragover="window.emailContactSheetMoveUi.over(event, 'row')"
                                    ondrop="window.emailContactSheetMoveUi.drop(event, 'row', {{ min($loop->iteration, $movableRowCount) }})"
                                @endif
                            >
                                @unless ($sheetPage['single_row'])
                                    <td class="px-4 py-4 align-top">
                                        <input wire:model.live="selectedContactSheetRowIds" type="checkbox" value="{{ $rowKey }}" @disabled(! $rowIsSelectable) class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-40">
                                    </td>
                                    <td class="px-4 py-4 align-top text-slate-700">
                                        <span class="font-semibold">{{ $loop->iteration }}</span>
                                    </td>
                                @endunless
                                @foreach ($contactSheetColumns as $column)
                                    <td class="px-4 py-4 align-top">
                                        <input
                                            wire:model.live.debounce.300ms="contactSheetRows.{{ $rowKey }}.{{ $column['key'] }}"
                                            onkeydown="if (event.key === 'Enter') { event.preventDefault(); }"
                                            type="{{ $column['key'] === 'email' ? 'email' : 'text' }}"
                                            @if (! in_array($column['key'], ['name', 'email'], true))
                                                list="contact-sheet-values-{{ $column['key'] }}"
                                            @endif
                                            placeholder="{{ $sheetPage['single_row'] ? 'null' : $column['label'] }}"
                                            class="w-full h-14 min-w-[14rem] rounded-2xl border-blue-200 bg-blue-50/60 px-4 text-base"
                                        >
                                    </td>
                                @endforeach
                                @unless ($sheetPage['single_row'])
                                    <td class="px-4 py-4 align-top text-right">
                                        @if ($rowIsSelectable)
                                            <div class="flex justify-end gap-2">
                                                @if ($movableRowCount > 1)
                                                    <button
                                                        onclick="window.emailContactSheetMoveUi.click(event, 'row', '{{ $rowKey }}', {{ $movableRowCount }})"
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
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rounded-[1.25rem] border border-blue-100 bg-white/95 p-4 space-y-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Lists</p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input wire:model.live.debounce.300ms="contactSheetListName" wire:keydown.enter.prevent="createContactSheetList" type="text" placeholder="New list name" class="w-full rounded-2xl border-blue-200 bg-blue-50/60 sm:w-56">
                        <button wire:click="createContactSheetList" data-confirm="Create a list from this contact sheet?" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">
                            Add list
                        </button>
                    </div>
                </div>

                @error('contactSheetListName')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror

                @if ($lists->isEmpty())
                    <div class="text-sm text-slate-500">No lists are available yet.</div>
                @else
                    <div class="max-h-48 overflow-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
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
            </div>

            <div class="flex flex-wrap justify-end gap-3 border-t border-blue-100 pt-4">
                <a href="{{ $sheetPage['back_url'] }}" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">{{ $sheetPage['cancel_label'] }}</a>
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">
                    {{ $sheetPage['submit_label'] }}
                </button>
            </div>

            @foreach ($contactSheetColumns as $column)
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
        </form>
    </x-card>

    @include('livewire.client.partials.contact-sheet-move-script')
</div>
