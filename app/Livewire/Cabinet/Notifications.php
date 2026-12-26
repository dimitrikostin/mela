<?php

namespace App\Livewire\Cabinet;

use App\Livewire\Concerns\RequiresCompany;
use App\Livewire\Concerns\UsesPager;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Уведомления')]
class Notifications extends Component
{
    use UsesPager, RequiresCompany, \App\Livewire\Concerns\SkipsIdlePoll;

    public function markRead(string $id): void
    {
        $this->company()->notifications()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
        $this->syncBadge();
    }

    public function markAllRead(): void
    {
        $this->company()->notifications()->whereNull('read_at')->update(['read_at' => now()]);
        $this->syncBadge();
    }

    /** Обновляет число непрочитанных в меню сразу, без перезагрузки страницы. */
    private function syncBadge(): void
    {
        $this->dispatch('subnav-badge', key: 'notifications', count: $this->company()->notifications()->whereNull('read_at')->count());
    }

    public function open(string $id)
    {
        $n = $this->company()->notifications()->findOrFail($id);

        if (! $n->read_at) {
            $n->update(['read_at' => now()]);
        }

        if ($n->url) {
            return $this->redirect($n->url);
        }
    }

    /** Новые и прочитанные уведомления компании. */
    protected function pollSignature(): string
    {
        $r = $this->company()->notifications()->toBase()
            ->selectRaw('max(id) as m, count(*) filter (where read_at is null) as u, max(read_at) as r')->first();

        return ($r->m ?? '').'|'.($r->u ?? 0).'|'.($r->r ?? '');
    }

    public function render()
    {
        $this->rememberPollSig();
        $company = $this->company();

        return view('livewire.cabinet.notifications', [
            'items' => $company->notifications()->latest('id')->paginate(15),
            'unread' => $company->notifications()->whereNull('read_at')->count(),
        ]);
    }
}
