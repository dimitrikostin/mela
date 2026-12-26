<?php

namespace App\Livewire\Concerns;

use App\Models\Company;

trait RequiresCompany
{
    public function bootRequiresCompany(): void
    {
        $user = auth()->user();
        abort_unless($user && ! $user->isAdmin() && $user->company, 403);
    }

    protected function company(): Company
    {
        return auth()->user()->company;
    }
}
