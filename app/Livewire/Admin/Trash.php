<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\Vacancy;
use App\Services\ModerationService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Удалённые вакансии')]
class Trash extends Component
{
    use UsesPager, RequiresAdmin, Flashes;

    public function restore(string $id, ModerationService $mod): void
    {
        $v = Vacancy::onlyTrashed()->findOrFail($id);
        $v->restore();
        $mod->audit(auth()->user(), 'vacancy.restore', 'vacancy', $v->id);
        $this->ok('Вакансия восстановлена.');
    }

    public function render()
    {
        return view('livewire.admin.trash', [
            'vacancies' => Vacancy::onlyTrashed()
                // вакансии удалённых пользователей (компания отключена) живут в «Удалённых пользователях»
                ->whereNotIn('company_id', \App\Models\Company::onlyTrashed()->select('id'))
                ->with('company')->latest('deleted_at')->paginate(15),
        ]);
    }
}
