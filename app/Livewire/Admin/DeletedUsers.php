<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\Company;
use App\Models\ExecutorProfile;
use App\Models\User;
use App\Services\AccountDestroyService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Удалённые пользователи')]
class DeletedUsers extends Component
{
    use UsesPager, RequiresAdmin, Flashes;

    #[Url(as: 'q')]
    public string $search = '';
    #[Url]
    public string $filter = 'all'; // all | not_exported | exported

    public ?string $destroyId = null;
    public string $confirmEmail = '';
    public string $note = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function startDestroy(string $id): void
    {
        $this->destroyId = $id;
        $this->confirmEmail = '';
        $this->note = '';
        $this->resetErrorBag();
    }

    public function cancelDestroy(): void
    {
        $this->destroyId = null;
    }

    public function destroyAccount(AccountDestroyService $service): void
    {
        $user = User::onlyTrashed()->whereNotNull('self_deleted_at')->findOrFail($this->destroyId);

        if (mb_strtolower(trim($this->confirmEmail)) !== mb_strtolower($user->email)) {
            $this->addError('confirmEmail', 'Введите почту этого пользователя точно так, как она указана выше.');
            return;
        }

        try {
            $service->destroy($user, auth()->user(), trim($this->note) ?: null);
        } catch (DomainException $e) {
            $this->addError('confirmEmail', $e->getMessage());
            return;
        }

        $this->destroyId = null;
        $this->ok('Аккаунт и все связанные данные уничтожены. Переписка у собеседников осталась с пометкой «Удалённый аккаунт».');
    }

    public function render()
    {
        $q = User::onlyTrashed()->whereNotNull('self_deleted_at')->latest('self_deleted_at');

        if ($this->filter === 'exported') {
            $q->whereNotNull('data_exported_at');
        } elseif ($this->filter === 'not_exported') {
            $q->whereNull('data_exported_at');
        }

        if (trim($this->search) !== '') {
            $like = '%'.mb_strtolower(trim($this->search)).'%';
            $q->where(fn ($w) => $w->whereRaw('lower(email) like ?', [$like])->orWhereRaw('lower(name) like ?', [$like]));
        }

        $users = $q->paginate(15);
        $ids = $users->pluck('id');

        $companies = Company::withTrashed()->whereIn('user_id', $ids)->get()->keyBy('user_id');
        $profiles = ExecutorProfile::withTrashed()->whereIn('user_id', $ids)->get()->keyBy('user_id');

        $vacancyCounts = DB::table('vacancies')->whereIn('company_id', $companies->pluck('id'))->selectRaw('company_id, count(*) n')->groupBy('company_id')->pluck('n', 'company_id');
        $serviceCounts = DB::table('executor_services')->whereIn('executor_profile_id', $profiles->pluck('id'))->selectRaw('executor_profile_id, count(*) n')->groupBy('executor_profile_id')->pluck('n', 'executor_profile_id');

        return view('livewire.admin.deleted-users', [
            'users' => $users,
            'companies' => $companies,
            'profiles' => $profiles,
            'vacancyCounts' => $vacancyCounts,
            'serviceCounts' => $serviceCounts,
            'destroyed' => DB::table('destroyed_accounts')->latest('destroyed_at')->limit(30)->get(),
            'target' => $this->destroyId ? User::onlyTrashed()->find($this->destroyId) : null,
        ]);
    }
}
