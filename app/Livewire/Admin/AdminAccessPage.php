<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Support\SiteSettings;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\IpUtils;

/** Домен админки и IP, с которых она открывается (только суперадмин). Защита от блокировки себя: свой IP и текущий домен обязательны. */
#[Title('Вход в админку')]
class AdminAccessPage extends Component
{
    use RequiresAdmin, Flashes;

    public string $host = '';
    public string $ips = '';

    public function mount(): void
    {
        $this->host = (string) SiteSettings::get('admin_host', '');
        $this->ips = (string) SiteSettings::get('admin_ips', '');
    }

    public function addMyIp(): void
    {
        $ip = (string) request()->ip();
        $list = $this->parse($this->ips);
        if (! in_array($ip, $list, true)) {
            $list[] = $ip;
        }
        $this->ips = implode("\n", $list);
    }

    public function save(): void
    {
        $host = strtolower(trim(preg_replace('~^https?://~i', '', $this->host), " /\t\n\r"));
        if ($host !== '' && ! preg_match('/^[a-z0-9.-]+\.[a-z0-9-]+$/', $host)) {
            $this->addError('host', 'Укажите домен без http и пути, например admin.мена.рф');

            return;
        }

        $list = $this->parse($this->ips);
        foreach ($list as $ip) {
            if (! $this->validIp($ip)) {
                $this->addError('ips', "Неверный адрес: {$ip}");

                return;
            }
        }

        $myIp = (string) request()->ip();
        $myHost = strtolower(request()->getHost());
        // Не даём закрыть доступ самому себе
        if ($list !== [] && ! SiteSettings::ipInRules($myIp, $list)) {
            $this->addError('ips', "Ваш текущий IP {$myIp} не входит в список — после сохранения вы потеряете доступ. Нажмите «Добавить мой IP».");

            return;
        }
        if ($host !== '' && $host !== $myHost && ! config('slonj.admin_host')) {
            $this->addError('host', "Сейчас админка открыта на {$myHost}. Откройте её по адресу https://{$host}/admin (домен уже должен указывать на сервер) и сохраните там — так вы проверите, что новый адрес работает.");

            return;
        }

        $before = ['host' => SiteSettings::get('admin_host', ''), 'ips' => SiteSettings::get('admin_ips', '')];
        SiteSettings::set('admin_host', $host);
        SiteSettings::set('admin_ips', implode("\n", $list));
        $this->host = $host;
        $this->ips = implode("\n", $list);

        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'admin_access.update', 'subject_type' => 'site', 'subject_id' => 'admin_access', 'details' => ['from' => $before, 'to' => ['host' => $host, 'ips' => $this->ips]]]);
        $this->ok('Сохранено.');
    }

    /** @return string[] */
    private function parse(string $raw): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw) ?: []))));
    }

    private function validIp(string $ip): bool
    {
        if (str_contains($ip, '/')) {
            [$net, $bits] = explode('/', $ip, 2);

            return filter_var($net, FILTER_VALIDATE_IP) && ctype_digit($bits) && IpUtils::checkIp($net, $ip);
        }

        return (bool) filter_var($ip, FILTER_VALIDATE_IP);
    }

    public function render()
    {
        return view('livewire.admin.admin-access', [
            'myIp' => (string) request()->ip(),
            'myHost' => request()->getHost(),
            'envHost' => (string) config('slonj.admin_host'),
            'envIps' => (string) config('slonj.admin_ips'),
            'mainUrl' => rtrim((string) config('app.url'), '/'),
        ]);
    }
}
