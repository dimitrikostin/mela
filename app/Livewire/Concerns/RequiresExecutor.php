<?php

namespace App\Livewire\Concerns;

use App\Models\ExecutorProfile;

trait RequiresExecutor
{
    public function bootRequiresExecutor(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isExecutor() && $user->executorProfile, 403);
    }

    protected function profile(): ExecutorProfile
    {
        return auth()->user()->executorProfile()->firstOrFail();
    }
}
