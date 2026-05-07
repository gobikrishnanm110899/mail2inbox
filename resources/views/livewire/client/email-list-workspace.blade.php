@php
    $pageMode = $pageMode ?? 'workspace';
    $isLibraryPage = $pageMode === 'library';
@endphp

@if ($isLibraryPage)
    <x-client.email-list-shell eyebrow="Sending Lists" title="Saved sending lists">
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

        <x-card title="List Library">
            <div class="mb-5 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="w-full xl:max-w-md">
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by list name" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <a href="{{ route('client.contacts') }}" class="rounded-full bg-blue-600 px-3 py-1 text-white shadow-sm shadow-blue-200/70 transition hover:bg-blue-700">Open contacts</a>
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700 ring-1 ring-blue-100">Valid email members only</span>
                    <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Actual contact data lives on Contacts</span>
                    <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Delete keeps contacts safe</span>
                </div>
            </div>

            @if ($lists->isEmpty())
                <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-12 text-center text-sm text-slate-500">
                    No sending lists are available yet. Create one from the <a href="{{ route('client.contacts') }}" class="font-semibold text-blue-700">Contacts page</a>.
                </div>
            @else
                <x-table>
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50/80 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">List</th>
                                <th class="px-4 py-3 font-semibold">Valid contacts</th>
                                <th class="px-4 py-3 font-semibold">Campaigns</th>
                                <th class="px-4 py-3 font-semibold">Updated</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white/90">
                            @foreach ($lists as $list)
                                <tr>
                                    <td class="px-4 py-4 align-top">
                                        <p class="font-semibold text-slate-900">{{ $list->name }}</p>
                                        @if ($list->campaigns_count > 0)
                                            <span class="mt-2 inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">History locked</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 align-top text-slate-700">{{ number_format($list->contacts_count) }}</td>
                                    <td class="px-4 py-4 align-top text-slate-700">{{ number_format($list->campaigns_count) }}</td>
                                    <td class="px-4 py-4 align-top text-slate-600">{{ $list->updated_at->format('M d, Y h:i A') }}</td>
                                    <td class="px-4 py-4 align-top text-right">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('client.lists.workspace', ['list' => $list->id, 'mode' => 'view']) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-blue-200 bg-white text-blue-700 transition hover:border-blue-400 hover:text-blue-900" title="View" aria-label="View">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .638C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </a>
                                            <a href="{{ route('client.lists.workspace', ['list' => $list->id, 'mode' => 'edit']) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-cyan-200 bg-white text-cyan-700 transition hover:border-cyan-400 hover:text-cyan-900" title="Edit" aria-label="Edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </a>
                                            <form method="POST" action="{{ route('client.lists.destroy', ['list' => $list->id]) }}" data-confirm="Delete this list? Contacts stay in your account.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-600 transition hover:border-rose-400 hover:text-rose-700" title="Delete" aria-label="Delete">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 7.5V6a2.25 2.25 0 012.25-2.25h0A2.25 2.25 0 0114.25 6v1.5m-6 0v10.125A2.625 2.625 0 0010.875 20.25h2.25a2.625 2.625 0 002.625-2.625V7.5M9.75 10.5v6m4.5-6v6" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-table>
                <div class="mt-4">{{ $lists->links() }}</div>
            @endif
        </x-card>

    </x-client.email-list-shell>
@else
    <x-client.email-list-shell eyebrow="Sending List" :title="$selectedList->name">
        <x-slot name="actions">
            <x-button :href="route('client.lists')" variant="secondary">Back to lists</x-button>
            <x-button :href="route('client.lists.workspace', ['list' => $selectedList->id, 'mode' => $mode === 'edit' ? 'view' : 'edit'])" variant="secondary">
                {{ $mode === 'edit' ? 'View list' : 'Edit list' }}
            </x-button>
            <form method="POST" action="{{ route('client.lists.destroy', ['list' => $selectedList->id]) }}" data-confirm="Delete this list? Contacts stay in your account.">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger">Delete list</x-button>
            </form>
        </x-slot>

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
                <div class="w-full xl:max-w-2xl">
                    <input wire:model.live.debounce.300ms="memberSearch" type="search" placeholder="Search names, email, list name, or any saved field" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
                </div>
                @if ($mode === 'edit')
                    <form wire:submit="renameSelectedList" data-confirm="Rename this list?" class="flex w-full flex-col gap-3 xl:w-auto xl:min-w-[24rem] xl:flex-row">
                        <input wire:model.blur="renameName" type="text" value="{{ $renameName }}" placeholder="List name" class="w-full rounded-2xl border-blue-200 bg-blue-50/60 xl:min-w-[16rem]">
                        <x-button type="submit">Save name</x-button>
                    </form>
                @endif
            </div>

            <div class="mt-4 flex flex-wrap gap-3 text-xs font-semibold">
                <span class="rounded-full bg-blue-600 px-3 py-1 text-white">List members</span>
                <a href="{{ route('client.contacts') }}" class="rounded-full bg-white px-3 py-1 text-blue-700 ring-1 ring-blue-100 transition hover:bg-blue-50">Open contacts</a>
                @if ($mode === 'edit')
                    <span class="rounded-full bg-cyan-50 px-3 py-1 text-cyan-700 ring-1 ring-cyan-100">Edit list membership</span>
                    <span class="rounded-full bg-rose-50 px-3 py-1 text-rose-700 ring-1 ring-rose-100">Remove from list</span>
                @endif
                <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700 ring-1 ring-blue-100">Valid contacts: {{ number_format($stats['members']) }}</span>
                <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Campaigns: {{ number_format($stats['campaigns']) }}</span>
                <span class="rounded-full bg-white px-3 py-1 text-slate-600 ring-1 ring-blue-100">Available valid contacts: {{ number_format($stats['available_contacts']) }}</span>
            </div>
        </x-card>

        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <x-client.email-list-workspace-tabs :list-id="$selectedList->id" :mode="$mode" />

        </div>

        @if ($mode === 'view')
            @if ($members->isEmpty())
                <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                    No contacts found for the current filter.
                </div>
            @else
                <x-table>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-blue-100 text-sm">
                                <thead class="bg-blue-50/80 text-left text-slate-500">
                                    <tr>
                                        <th class="w-[14rem] min-w-[14rem] px-4 py-3 font-semibold">Names</th>
                                        <th class="w-[16rem] min-w-[16rem] px-4 py-3 font-semibold">Email</th>
                                        @foreach ($extraColumns as $column)
                                            <th class="w-[12rem] min-w-[12rem] px-4 py-3 font-semibold">{{ $column['label'] }}</th>
                                        @endforeach
                                        <th class="w-56 min-w-[14rem] px-4 py-3 font-semibold">Lists</th>
                                        <th class="px-4 py-3 font-semibold text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-blue-50 bg-white/90">
                                    @foreach ($members as $member)
                                        @php
                                            $nameParts = collect(preg_split('/\s*\/\s*/', (string) ($member->name ?? '')) ?: [])
                                                ->map(fn ($value) => trim((string) $value))
                                                ->filter()
                                                ->values();
                                            $contactLists = $member->emailLists->values();
                                            $visibleContactLists = $contactLists->take(2);
                                            $hiddenContactLists = $contactLists->slice(2)->values();
                                            $hiddenListNames = $hiddenContactLists->pluck('name')->join(', ');
                                            $isHighlighted = $highlightContactId === $member->id;
                                        @endphp
                                        <tr id="list-contact-row-{{ $member->id }}" wire:key="list-contact-view-row-{{ $member->id }}" tabindex="-1" class="{{ $isHighlighted ? 'bg-amber-50/70' : '' }}">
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
                                                @if ($member->email)
                                                    <p class="break-words leading-6">{{ $member->email }}</p>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            @foreach ($extraColumns as $column)
                                                @php
                                                    $parts = collect(preg_split('/\s*\/\s*/', (string) data_get($member->extra_data ?? [], $column['key'], '')) ?: [])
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
                                                    <a href="{{ route('client.lists.workspace', ['list' => $selectedList->id, 'mode' => 'edit', 'highlight' => $member->id]) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-blue-200 bg-white text-blue-700 transition hover:border-blue-400 hover:text-blue-900" title="Edit" aria-label="Edit">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                        </svg>
                                                    </a>
                                                    <button wire:click="removeContactFromList({{ $member->id }})" data-confirm="Remove this contact from the list? The contact stays in your account." type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-600 transition hover:border-rose-400 hover:text-rose-700" title="Remove from list" aria-label="Remove from list">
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

                    <div class="mt-4">{{ $members->links() }}</div>
            @endif
        @endif

        @if ($mode === 'edit')
            <x-card>
                <form method="POST" action="{{ route('client.lists.members.save', ['list' => $selectedList->id]) }}" class="space-y-4">
                    @csrf
                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-xs">
                            <p wire:loading.delay wire:target="editingRows,saveEditingRows" class="font-semibold text-blue-700">Saving changes...</p>
                            <p wire:loading.remove.delay wire:target="editingRows,saveEditingRows" class="text-slate-500">Save rows writes the values currently shown in this table.</p>
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-blue-600 to-cyan-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:from-blue-700 hover:to-cyan-600">
                            Save rows
                        </button>
                    </div>

                    @error('editingRows')
                        <p class="mb-4 text-sm text-rose-600">{{ $message }}</p>
                    @enderror

                    @php
                        $membersById = $members->getCollection()->keyBy('id');
                    @endphp

                    <x-table>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-blue-100 text-sm">
                            <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">#</th>
                                    <th class="w-[15rem] min-w-[15rem] px-4 py-3 font-semibold">Names</th>
                                    <th class="w-[18rem] min-w-[18rem] px-4 py-3 font-semibold">Email</th>
                                    @foreach ($extraColumns as $column)
                                        <th class="w-[12rem] min-w-[12rem] px-4 py-3 font-semibold">{{ $column['label'] }}</th>
                                    @endforeach
                                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 bg-white/90">
                                @foreach ($editingRows as $rowKey => $row)
                                    @php
                                        $row = is_array($row) ? $row : [];
                                        $member = ctype_digit((string) $rowKey) ? $membersById->get((int) $rowKey) : null;
                                        $isHighlighted = $member && $highlightContactId === (int) $member->id;
                                    @endphp
                                    <tr id="list-contact-row-{{ $rowKey }}" wire:key="list-contact-edit-row-{{ $rowKey }}" tabindex="-1" class="{{ $isHighlighted ? 'bg-amber-50/70' : '' }}">
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            <span class="font-semibold">{{ (($members->currentPage() - 1) * $members->perPage()) + $loop->iteration }}</span>
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            <input name="rows[{{ $rowKey }}][name]" type="text" value="{{ $row['name'] ?? '' }}" class="w-full min-w-[15rem] rounded-2xl border-blue-200 bg-blue-50/60 px-4 text-sm" placeholder="Enter names">
                                        </td>
                                        <td class="px-4 py-4 align-top text-slate-700">
                                            <input name="rows[{{ $rowKey }}][email]" type="email" value="{{ $row['email'] ?? '' }}" class="w-full min-w-[18rem] rounded-2xl border-blue-200 bg-blue-50/60 px-4 text-sm" placeholder="Enter email">
                                        </td>
                                        @foreach ($extraColumns as $column)
                                            <td class="px-4 py-4 align-top text-slate-700">
                                                <input name="rows[{{ $rowKey }}][{{ $column['key'] }}]" type="text" value="{{ $row[$column['key']] ?? '' }}" list="list-workspace-values-{{ $column['key'] }}" class="w-full min-w-[12rem] rounded-2xl border-blue-200 bg-blue-50/60 px-4 text-sm" placeholder="Enter value">
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-4 align-top text-right">
                                            @if ($member)
                                                <div class="flex justify-end gap-2">
                                                    <button name="save_contact_id" value="{{ $member->id }}" type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-emerald-200 bg-white text-emerald-600 transition hover:border-emerald-400 hover:text-emerald-700" title="Save row" aria-label="Save row">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                        </svg>
                                                    </button>
                                                    <button wire:click="removeContactFromList({{ $member->id }})" data-confirm="Remove this contact from the list? The contact stays in your account." type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-600 transition hover:border-rose-400 hover:text-rose-700" title="Remove from list" aria-label="Remove from list">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 7.5V6a2.25 2.25 0 012.25-2.25h0A2.25 2.25 0 0114.25 6v1.5m-6 0v10.125A2.625 2.625 0 0010.875 20.25h2.25a2.625 2.625 0 002.625-2.625V7.5M9.75 10.5v6m4.5-6v6" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="text-slate-300">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    </x-table>

                    @if ($members->hasPages())
                        <div class="mt-4">{{ $members->links() }}</div>
                    @endif
                </form>
            </x-card>

            @foreach ($extraColumns as $column)
                @php
                    $values = collect($contactSheetSuggestions[$column['key']] ?? [])
                        ->prepend('null')
                        ->unique()
                        ->values();
                @endphp
                <datalist id="list-workspace-values-{{ $column['key'] }}">
                    @foreach ($values as $value)
                        <option value="{{ $value }}"></option>
                    @endforeach
                </datalist>
            @endforeach
        @endif

        @if ($showAttachModal)
            <x-client.email-list-dialog eyebrow="Add Contacts" title="Add account contacts to this list" description="Select valid-email account contacts and attach them to this sending list." close-action="closeAttachModal" max-width="max-w-3xl">
                <div class="space-y-5">
                    <div>
                        <input wire:model.live.debounce.300ms="librarySearch" type="search" placeholder="Search account contacts by name or email" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
                    </div>

                    @if ($availableContacts->isEmpty())
                        <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                            No valid-email account contacts are available to add with the current search.
                        </div>
                    @else
                        <form wire:submit="addSelectedContacts" data-confirm="Add selected contacts to this list?" class="space-y-5">
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($availableContacts as $contact)
                                    <label class="flex items-start gap-3 rounded-[1.25rem] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-slate-700" wire:key="attach-contact-{{ $contact->id }}">
                                        <input wire:model.live="selectedAttachIds" type="checkbox" value="{{ $contact->id }}" class="mt-1 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                        <span>
                                            <span class="block font-semibold text-slate-900">{{ trim((string) ($contact->name ?? '')) !== '' ? $contact->name : 'Unnamed contact' }}</span>
                                            <span class="mt-1 block text-xs text-slate-500">{{ trim((string) ($contact->email ?? '')) !== '' ? $contact->email : '-' }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('selectedAttachIds') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                            @error('selectedAttachIds.*') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                            <div class="flex flex-wrap gap-3">
                                <x-button type="submit">Add selected contacts</x-button>
                                <button wire:click="closeAttachModal" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">Cancel</button>
                            </div>
                        </form>
                    @endif
                </div>
            </x-client.email-list-dialog>
        @endif
    </x-client.email-list-shell>
@endif
