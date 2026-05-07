<?php

namespace App\Traits;

use Livewire\WithPagination;

trait HasPagination
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
}
