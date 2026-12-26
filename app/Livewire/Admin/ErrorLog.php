<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\ErrorReport;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Журнал ошибок сайта: одинаковые ошибки склеены, у каждой видно число повторений, трассировку и сообщения посетителей. */
#[Title('Ошибки')]
class ErrorLog extends Component
{
    use UsesPager, RequiresAdmin, Flashes;

    #[Url]
    public string $status = 'open';

    #[Url]
    public string $search = '';

    #[Url(as: 'open')]
    public ?string $openId = null;

    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function mount(): void
    {
        $this->markSeen();
    }

    public function toggle(string $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
        $this->markSeen();
    }

    private function markSeen(): void
    {
        if ($this->openId) {
            ErrorReport::whereKey($this->openId)->where('status', 'new')->update(['status' => 'seen']);
        }
    }

    public function resolve(string $id): void
    {
        ErrorReport::whereKey($id)->update(['status' => 'resolved', 'resolved_at' => now()]);
        $this->ok('Ошибка отмечена исправленной. Если она повторится, появится снова.');
    }

    public function reopen(string $id): void
    {
        ErrorReport::whereKey($id)->update(['status' => 'new', 'resolved_at' => null]);
        $this->ok('Ошибка возвращена в новые.');
    }

    public function delete(string $id): void
    {
        ErrorReport::whereKey($id)->delete();
        if ($this->openId === $id) {
            $this->openId = null;
        }
        $this->ok('Запись удалена.');
    }

    public function clearResolved(): void
    {
        $n = ErrorReport::where('status', 'resolved')->delete();
        $this->ok("Удалено исправленных записей: {$n}.");
    }

    public function render()
    {
        $q = ErrorReport::with('user');

        match ($this->status) {
            'new' => $q->where('status', 'new'),
            'resolved' => $q->where('status', 'resolved'),
            'all' => null,
            default => $q->whereIn('status', ['new', 'seen']),
        };

        $s = trim($this->search);
        if ($s !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $q->where(fn ($w) => $w->where('message', 'ilike', $like)->orWhere('exception', 'ilike', $like)->orWhere('file', 'ilike', $like)->orWhere('path', 'ilike', $like));
        }

        return view('livewire.admin.error-log', ['reports' => $q->orderByDesc('last_seen_at')->paginate(10)]);
    }
}
