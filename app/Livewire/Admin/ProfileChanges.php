<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\OpensRow;
use App\Livewire\Concerns\UsesPager;
use App\Models\Company;
use App\Models\CompanyProfileChange;
use App\Services\ModerationService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Правки профилей')]
class ProfileChanges extends Component
{
    use UsesPager, RequiresAdmin, Flashes, OpensRow;

    #[Url]
    public string $filter = 'new';

    public ?string $revertId = null; // id правки, для которой открыта форма отката
    public ?string $blockId = null; // id компании, для которой открыта форма блокировки
    public string $note = '';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    /** Помечает правки просмотренными и уведомляет компании, что изменения приняты. */
    private function acceptItems($items): void
    {
        foreach ($items as $item) {
            $item->update(['reviewed_at' => now(), 'reviewed_by' => auth()->id()]);

            if ($item->company) {
                app(\App\Services\NotificationService::class)->profileChangesAccepted($item->company, array_keys((array) $item->changes));
            }
        }
    }

    public function markReviewed(string $id): void
    {
        $this->acceptItems(CompanyProfileChange::whereKey($id)->whereNull('reviewed_at')->get());
        $this->closeRow();
    }

    public function markAllReviewed(): void
    {
        $this->acceptItems(CompanyProfileChange::whereNull('reviewed_at')->get());
        $this->closeRow();
        $this->ok('Все правки отмечены просмотренными.');
    }

    public function startRevert(string $changeId): void
    {
        $this->revertId = $changeId;
        $this->blockId = null;
        $this->note = '';
        $this->resetErrorBag();
    }

    public function cancelRevert(): void
    {
        $this->revertId = null;
    }

    /** Вернуть прежние значения полей (данные компании уже показываются на сайте, поэтому правку можно откатить). */
    public function revert(): void
    {
        $this->validate(['note' => 'required|string|min:3|max:1000']);

        $item = CompanyProfileChange::with('company')->findOrFail($this->revertId);
        $company = $item->company;
        $restore = [];

        foreach ((array) $item->changes as $field => $c) {
            if (array_key_exists($field, CompanyProfileChange::LABELS)) {
                $restore[$field] = ($c['old'] ?? null) === '' ? null : ($c['old'] ?? null);
            }
        }

        if ($restore) {
            $company->update($restore);
        }

        $item->update(['reviewed_at' => now(), 'reviewed_by' => auth()->id()]);
        app(\App\Services\NotificationService::class)->notify($company, 'warning', 'Правка данных компании отклонена',
            'Мы вернули прежние значения: '.collect(array_keys($restore))->map(fn ($f) => CompanyProfileChange::LABELS[$f] ?? $f)->implode(', ').'. Причина: '.trim($this->note), route('cabinet.company', [], false));
        app(ModerationService::class)->audit(auth()->user(), 'company.profile_revert', 'company', $company->id, ['fields' => array_keys($restore), 'note' => trim($this->note)]);

        $this->revertId = null;
        $this->closeRow();
        $this->ok('Правки откатены, компания получила уведомление с причиной.');
    }

    public function startBlock(string $companyId): void
    {
        $this->blockId = $companyId;
        $this->revertId = null;
        $this->note = '';
        $this->resetErrorBag();
    }

    public function cancelBlock(): void
    {
        $this->blockId = null;
    }

    public function block(ModerationService $mod): void
    {
        $this->validate(['note' => 'required|string|min:3|max:1000']);

        $company = Company::findOrFail($this->blockId);

        if (! $company->isApproved()) {
            $this->blockId = null;
            return;
        }

        $n = $mod->blockCompany($company, auth()->user(), $this->note);
        $this->blockId = null;
        $this->closeRow();
        $this->ok('Компания заблокирована.'.($n ? " Приостановлено вакансий: {$n}." : ''));
    }

    public function unblock(string $companyId, ModerationService $mod): void
    {
        $company = Company::findOrFail($companyId);

        if ($company->verification_status === 'blocked') {
            $resumed = $mod->unblockCompany($company, auth()->user());
            $this->closeRow();
            $this->ok('Блокировка снята.'.($resumed ? " Возобновлено вакансий: {$resumed}." : ''));
        }
    }

    public function render()
    {
        $q = CompanyProfileChange::with(['company.type', 'reviewer']);

        if ($this->filter === 'new') {
            $q->whereNull('reviewed_at');
        }

        return view('livewire.admin.profile-changes', [
            'items' => $q->latest('id')->paginate(10),
            'newCount' => CompanyProfileChange::whereNull('reviewed_at')->count(),
        ]);
    }
}
