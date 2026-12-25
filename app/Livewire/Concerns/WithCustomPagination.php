<?php

namespace App\Livewire\Concerns;

use Livewire\WithPagination;

trait WithCustomPagination
{
    use WithPagination;

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function paginationSimpleView(): string
    {
        return 'partials.pagination-simple';
    }
}
