@props([
    'listId',
    'mode' => 'view',
])

<div class="flex flex-wrap gap-2">
    <a href="{{ route('client.lists.workspace', ['list' => $listId, 'mode' => 'view']) }}" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $mode === 'view' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">View</a>
    <a href="{{ route('client.lists.workspace', ['list' => $listId, 'mode' => 'edit']) }}" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $mode === 'edit' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">Edit</a>
</div>
