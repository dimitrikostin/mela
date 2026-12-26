<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Support\SiteSettings;
use Livewire\Component;

/**
 * Срок размещения: вакансии (kind=vacancy) или оплаченного периода услуги (kind=service).
 * Новый срок действует для новых публикаций и оплат; уже размещённые и оплаченные сохраняют свой срок.
 * Финансы считают оплаты услуг по сроку, действовавшему на момент оплаты, а пакеты вакансий — по фактическому сроку каждой вакансии.
 */
class TermDays extends Component
{
    use RequiresAdmin, Flashes;

    public string $kind = 'vacancy';
    public string $days = '';

    public function mount(string $kind = 'vacancy'): void
    {
        $this->kind = $kind === 'service' ? 'service' : 'vacancy';
        $this->days = (string) $this->current();
    }

    private function key(): string
    {
        return $this->kind === 'service' ? 'service_period_days' : 'vacancy_days';
    }

    private function current(): int
    {
        return $this->kind === 'service' ? (int) config('slonj.executor.period_days', 30) : (int) config('slonj.vacancy_days', 21);
    }

    public function save(): void
    {
        $this->validate(['days' => 'required|integer|min:1|max:365'], [], ['days' => 'срок']);
        $old = $this->current();
        $new = (int) $this->days;

        SiteSettings::set($this->key(), (string) $new);
        SiteSettings::applyTerms();

        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'terms.'.$this->kind, 'subject_type' => 'site', 'subject_id' => $this->key(), 'details' => ['from' => $old, 'to' => $new]]);
        $this->ok('Срок сохранён: '.$new.' '.trans_choice('день|дня|дней', $new).'. Действует для новых '.($this->kind === 'service' ? 'оплат' : 'публикаций').'.');
    }

    public function render()
    {
        return view('livewire.admin.term-days');
    }
}
