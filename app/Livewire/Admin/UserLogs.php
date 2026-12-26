<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Пользователи')]
class UserLogs extends Component
{
    use RequiresAdmin, UsesPager;

    #[Url(as: 'q')]
    public string $search = '';

    /** Сортировка: new — по дате регистрации, login — по последнему входу */
    #[Url(as: 'sort')]
    public string $sort = 'new';

    #[Url(as: 'who')]
    public string $who = '';

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function updatedWho(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);
        $like = '%'.mb_strtolower(str_replace(['%', '_'], ['\\%', '\\_'], $term)).'%';

        $users = User::query()
            ->where('role', '!=', 'admin')
            ->with(['company:id,user_id,name,inn,verification_status', 'executorProfile:id,user_id,display_name'])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(email) like ?', [$like])
                ->orWhereIn('id', \App\Models\Company::where(fn ($c) => $c->whereRaw('lower(name) like ?', [$like])->orWhere('inn', 'like', $like))->select('user_id'))
                ->orWhereIn('id', \App\Models\ExecutorProfile::whereRaw('lower(display_name) like ?', [$like])->select('user_id'))
                // реф-номер услуги, заявки или вакансии — сразу к её владельцу
                ->orWhereIn('id', \App\Models\ExecutorProfile::whereIn('id', \App\Models\ExecutorService::where('ref', mb_strtoupper($term))->select('executor_profile_id'))->select('user_id'))
                ->orWhereIn('id', \App\Models\ServiceRequest::where('ref', mb_strtoupper($term))->select('customer_id'))
                ->orWhereIn('id', \App\Models\Company::whereIn('id', \App\Models\Vacancy::withTrashed()->where('ref', mb_strtoupper($term))->select('company_id'))->select('user_id'))))
            ->when($this->who === 'company', fn ($q) => $q->whereHas('company'))
            ->when($this->who === 'executor', fn ($q) => $q->whereHas('executorProfile'))
            ->when($this->who === 'customer', fn ($q) => $q->whereDoesntHave('company')->whereDoesntHave('executorProfile'))
            ->when($this->who === 'unverified', fn ($q) => $q->whereNull('email_verified_at'))
            ->when($this->sort === 'login', fn ($q) => $q->orderByRaw('last_login_at desc nulls last'), fn ($q) => $q->orderByDesc('created_at'))
            ->paginate(30);

        return view('livewire.admin.user-logs', ['users' => $users, 'total' => User::where('role', '!=', 'admin')->count()]);
    }
}
