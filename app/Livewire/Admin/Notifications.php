<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\AdminNotification;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Уведомления')]
class Notifications extends Component
{
    use UsesPager, RequiresAdmin;

    /** Виды уведомлений: ключ => [подпись, цвет, шаблоны заголовка (ILIKE)]. «Прочее» — всё, что не подошло. */
    public const CATS = [
        'companies' => ['Компании', '#2f6fd0', ['Компани%', 'Данные компании%', 'Новая компания%']],
        'vacancies' => ['Вакансии', '#6a2f8f', ['%акансия%', '%акансии%']],
        'executors' => ['Исполнители', '#2a9d8f', ['Исполнитель%']],
        'requests' => ['Заявки', '#c2477a', ['Новая заявка%']],
        'money' => ['Оплаты и возвраты', '#1a7f4b', ['Новая оплата%', 'Возврат%', 'Заявка на возврат%', 'Подписка%', 'Robokassa%']],
        'users' => ['Пользователи и ошибки', '#e0801e', ['Пользователь%']],
        'other' => ['Прочее', '#8c8c8c', []],
    ];

    #[Url(as: 'f', except: 'all')]
    public string $f = 'all';

    /** Поиск по заголовку и тексту уведомления: слова через пробел, должны встретиться все. */
    #[Url(as: 'q', except: '')]
    public string $q = '';

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->q = '';
        $this->resetPage();
    }

    public function selected(): array
    {
        $all = array_keys(self::CATS);

        if ($this->f === 'none') {
            return [];
        }

        return $this->f === 'all' || $this->f === '' ? $all : array_values(array_intersect($all, explode(',', $this->f)));
    }

    public function toggle(string $key): void
    {
        $sel = $this->selected();
        $sel = in_array($key, $sel, true) ? array_values(array_diff($sel, [$key])) : array_merge($sel, [$key]);
        $this->setSel($sel);
    }

    public function toggleAll(): void
    {
        $this->setSel(count($this->selected()) === count(self::CATS) ? [] : array_keys(self::CATS));
    }

    private function setSel(array $sel): void
    {
        $this->f = count($sel) === count(self::CATS) ? 'all' : ($sel ? implode(',', $sel) : 'none');
        $this->resetPage();
    }

    public function markRead(string $id): void
    {
        AdminNotification::whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
        $this->syncBadge();
    }

    public function markAllRead(): void
    {
        AdminNotification::whereNull('read_at')->update(['read_at' => now()]);
        $this->syncBadge();
    }

    /** Обновляет число непрочитанных в меню сразу, без перезагрузки страницы. */
    private function syncBadge(): void
    {
        $this->dispatch('subnav-badge', key: 'notifications', count: AdminNotification::whereNull('read_at')->count());
    }

    public function open(string $id)
    {
        $n = AdminNotification::findOrFail($id);

        if (! $n->read_at) {
            $n->update(['read_at' => now()]);
        }

        if ($n->url) {
            return $this->redirect($n->url);
        }
    }

    public function render()
    {
        $sel = $this->selected();
        $q = AdminNotification::latest('id');

        if (count($sel) < count(self::CATS)) {
            $known = collect(self::CATS)->flatMap(fn ($c) => $c[2])->all();
            $q->where(function ($w) use ($sel, $known) {
                $w->whereRaw('false');
                foreach ($sel as $key) {
                    $pats = self::CATS[$key][2];
                    if ($pats) {
                        $w->orWhere(fn ($x) => collect($pats)->each(fn ($p) => $x->orWhere('title', 'ilike', $p)));
                    } else {
                        $w->orWhere(fn ($x) => collect($known)->each(fn ($p) => $x->where('title', 'not ilike', $p)));
                    }
                }
            });
        }

        $words = array_slice(array_values(array_filter(preg_split('/\s+/u', trim(mb_substr($this->q, 0, 100))) ?: [])), 0, 6);
        foreach ($words as $w) {
            $like = '%'.addcslashes($w, '\\%_').'%';
            $q->where(fn ($x) => $x->where('title', 'ilike', $like)->orWhere('body', 'ilike', $like));
        }

        return view('livewire.admin.notifications', [
            'searching' => $words !== [],
            'sel' => $sel,
            'cats' => self::CATS,
            'items' => $q->paginate(30),
            'unread' => AdminNotification::whereNull('read_at')->count(),
        ]);
    }
}
