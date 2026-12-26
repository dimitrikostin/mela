<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AccessLog;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Livewire\Concerns\UsesPager;

#[Title('Журнал доступа')]
class AccessLogView extends Component
{
    use RequiresAdmin, UsesPager;

    #[Url]
    public string $event = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function updatedPeriod(): void { $this->resetPage(); }
    public function updatedFrom(): void { $this->resetPage(); }
    public function updatedTo(): void { $this->resetPage(); }
    public function updatedEvent(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function render()
    {
        $q = AccessLog::with('user:id,name,email')->latest('id');

        $error = null;
        try {
            [$f, $t] = \App\Support\Journals::range($this->period, $this->from, $this->to);
            $q->whereBetween('created_at', [$f, $t]);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
            $q->whereRaw('1 = 0');
        }

        if ($this->event !== '' && isset(AccessLog::EVENTS[$this->event])) {
            $q->where('event', $this->event);
        }

        $s = trim($this->search);
        if ($s !== '') {
            $q->where(function ($w) use ($s) {
                $w->where('ip', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'ilike', "%{$s}%")->orWhere('name', 'ilike', "%{$s}%"))
                    ->orWhereRaw('details::text ilike ?', ["%{$s}%"]);
            });
        }

        return view('livewire.admin.access-log', [
            'logs' => $q->paginate(50), 'events' => AccessLog::EVENTS, 'error' => $error,
            'pdfQuery' => ['period' => $this->period, 'from' => $this->from, 'to' => $this->to, 'event' => $this->event, 'search' => $this->search],
        ]);
    }
}
