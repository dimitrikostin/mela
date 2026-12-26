<?php

namespace App\Livewire\Concerns;

use Livewire\WithPagination;

trait UsesPager
{
    use WithPagination;

    public function paginationView(): string
    {
        return 'pagination.pager';
    }
}
