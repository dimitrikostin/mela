<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Support\MailDomains as Lists;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Почтовые домены')]
class MailDomains extends Component
{
    use RequiresAdmin, Flashes;

    public string $tlds = '';
    public string $domains = '';
    public string $blocked = '';
    public string $shared = ''; // список «общедоступная почта» (ключ настройки: public)

    public string $check = '';

    private const LABELS = ['tlds' => 'Зоны российской почты', 'domains' => 'Российские почтовые сервисы', 'blocked' => 'Запрещённые домены', 'shared' => 'Почта общего пользования'];

    public function mount(): void
    {
        $this->load();
    }

    private function load(): void
    {
        $this->tlds = Lists::toText(Lists::get('tlds'));
        $this->domains = Lists::toText(Lists::get('domains'));
        $this->blocked = Lists::toText(Lists::get('blocked'));
        $this->shared = Lists::toText(Lists::get('public'));
    }

    public function save(): void
    {
        $this->validate(
            ['tlds' => 'required|string|max:5000', 'domains' => 'nullable|string|max:20000', 'blocked' => 'nullable|string|max:20000', 'shared' => 'nullable|string|max:20000'],
            ['tlds.required' => 'Нужна хотя бы одна зона, например ru: иначе российскую почту никто не сможет указать.'],
        );

        foreach (['tlds' => true, 'domains' => false, 'blocked' => false, 'shared' => false] as $field => $zones) {
            $bad = Lists::invalid($this->{$field}, $zones);
            if ($bad) {
                $this->addError($field, 'Не похоже на '.($zones ? 'зону' : 'домен').': '.implode(', ', array_slice($bad, 0, 5)).(count($bad) > 5 ? ' и ещё '.(count($bad) - 5) : '').'. '.($zones ? 'Пример: ru' : 'Пример: example.com'));
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $new = [
            'tlds' => Lists::parse($this->tlds), 'domains' => Lists::parse($this->domains),
            'blocked' => Lists::parse($this->blocked), 'public' => Lists::parse($this->shared),
        ];

        if (! $new['tlds']) {
            $this->addError('tlds', 'Нужна хотя бы одна зона.');
            return;
        }

        $changed = [];
        foreach ($new as $list => $items) {
            if ($items !== Lists::get($list)) {
                $changed[$list] = count($items);
            }
            Lists::save($list, $items);
        }

        $this->load();
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'mail-domains.save', 'subject_type' => 'site', 'subject_id' => 'mail-domains', 'details' => ['changed' => $changed]]);
        $this->ok($changed ? 'Сохранено. Новые правила действуют сразу.' : 'Ничего не изменилось.');
    }

    public function resetDefaults(): void
    {
        Lists::reset();
        $this->load();
        $this->resetErrorBag();
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'mail-domains.reset', 'subject_type' => 'site', 'subject_id' => 'mail-domains', 'details' => []]);
        $this->ok('Списки возвращены к значениям по умолчанию.');
    }

    public function render()
    {
        $result = null;
        $email = trim($this->check);

        if ($email !== '' && str_contains($email, '@')) {
            $domain = \App\Rules\MailDomain::domain($email);
            $result = [
                'domain' => $domain,
                'ru' => \App\Rules\RuEmail::isRussian($email),
                'blocked' => Lists::matches($domain, 'blocked'),
                'public' => Lists::matches($domain, 'public'),
            ];
        }

        return view('livewire.admin.mail-domains', [
            'result' => $result,
            'custom' => collect(Lists::LISTS)->contains(fn ($l) => Lists::isCustom($l)),
        ]);
    }
}
