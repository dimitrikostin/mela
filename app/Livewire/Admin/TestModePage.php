<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Support\SiteSettings;
use App\Support\TestMode;
use App\Models\GatewayPayment;
use App\Payments\GatewayService;
use App\Payments\Robokassa;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Тестовый режим')]
class TestModePage extends Component
{
    use RequiresAdmin, Flashes;

    public bool $enabled = false;
    public bool $restrict = false;
    public bool $pay = true;
    public bool $no2fa = true;
    public bool $mailLog = true;
    public bool $cityDialog = false;
    public string $ips = '';
    public bool $bannerOn = true;
    public string $banner = '';

    // Режим dev-платежей
    public bool $payWlOn = false;
    public string $payWl = '';

    // Robokassa
    public bool $rkOn = false;
    public string $rkMode = 'test'; // test | live
    public bool $rkIframe = true;
    public bool $rkReceipt = false;

    public function mount(): void
    {
        $this->enabled = TestMode::on();
        $this->restrict = SiteSettings::get('test_restrict') === '1';
        $this->pay = SiteSettings::get('test_pay', '1') === '1';
        $this->no2fa = SiteSettings::get('test_no2fa', '1') === '1';
        $this->mailLog = SiteSettings::get('test_mail_log', '1') === '1';
        $this->cityDialog = SiteSettings::get('test_city_dialog') === '1';
        $this->ips = implode("\n", TestMode::ips());
        $this->bannerOn = SiteSettings::get('test_banner_on', '1') === '1';
        $this->banner = (string) SiteSettings::get('test_banner', '');
        $this->payWlOn = \App\Support\PayWhitelist::on();
        $this->payWl = implode("\n", \App\Support\PayWhitelist::emails());
        $this->rkOn = Robokassa::switchedOn();
        $this->rkMode = Robokassa::testMode() ? 'test' : 'live';
        $this->rkIframe = Robokassa::iframe();
        $this->rkReceipt = Robokassa::receiptOn();
    }

    public function savePayWhitelist(): void
    {
        $raw = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', mb_strtolower($this->payWl)) ?: [])));
        $bad = array_filter($raw, fn ($e) => ! filter_var($e, FILTER_VALIDATE_EMAIL));

        if ($bad) {
            $this->addError('payWl', 'Не похоже на e-mail: '.implode(', ', array_slice($bad, 0, 5)).'.');

            return;
        }

        $emails = array_values(array_unique($raw));

        if ($this->payWlOn && ! $emails) {
            $this->addError('payWl', 'Добавьте хотя бы один e-mail, иначе оплатить не сможет никто.');

            return;
        }

        SiteSettings::set('pay_whitelist_on', $this->payWlOn ? '1' : '0');
        SiteSettings::set('pay_whitelist', implode("\n", $emails));
        $this->payWl = implode("\n", $emails);

        AdminAuditLog::create([
            'admin_id' => auth()->id(), 'action' => 'pay_whitelist', 'subject_type' => 'settings', 'subject_id' => '0',
            'details' => ['on' => $this->payWlOn, 'count' => count($emails)],
        ]);

        $this->ok($this->payWlOn ? 'Режим dev-платежей включён: оплачивать могут только пользователи из списка ('.count($emails).').' : 'Режим dev-платежей выключен: оплата доступна всем.');
    }

    public function saveRobokassa(): void
    {
        if ($locked = Robokassa::lockedMode()) {
            $this->rkMode = $locked;
        }
        $test = $this->rkMode !== 'live';
        if ($this->rkOn && ($miss = Robokassa::missing($test))) {
            $this->addError('rk', 'Для '.($test ? 'тестового' : 'боевого').' режима не заданы в .env: '.implode(', ', $miss).'. Robokassa не включена.');

            return;
        }

        SiteSettings::set('robokassa_on', $this->rkOn ? '1' : '0');
        SiteSettings::set('robokassa_test', $test ? '1' : '0');
        SiteSettings::set('robokassa_iframe', $this->rkIframe ? '1' : '0');
        SiteSettings::set('robokassa_receipt', $this->rkReceipt ? '1' : '0');

        AdminAuditLog::create([
            'admin_id' => auth()->id(),
            'action' => 'robokassa',
            'subject_type' => 'settings',
            'subject_id' => '0',
            'details' => ['on' => $this->rkOn, 'test' => $test, 'iframe' => $this->rkIframe, 'receipt' => $this->rkReceipt],
        ]);

        $this->ok(! $this->rkOn ? 'Robokassa выключена.' : ($test ? 'Robokassa включена в тестовом режиме: деньги не списываются.' : 'Robokassa включена: принимаются реальные платежи.'));
    }

    /** Спросить у Robokassa статус попытки оплаты (зависшая операция). */
    public function checkGateway(int $id, GatewayService $gateway): void
    {
        $gp = GatewayPayment::findOrFail($id);
        $status = $gateway->sync($gp);
        $this->ok('InvId '.$gp->id.': '.(GatewayPayment::STATUSES[$status] ?? $status).'.');
    }

    public function addMyIp(): void
    {
        $ip = (string) request()->ip();
        $cur = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->ips) ?: [])));

        if (! in_array($ip, $cur, true)) {
            $cur[] = $ip;
        }

        $this->ips = implode("\n", $cur);
    }

    public function save(): void
    {
        $this->banner = trim(preg_replace('/\s+/u', ' ', $this->banner));
        $this->validate(['ips' => 'nullable|string|max:2000', 'banner' => 'nullable|string|max:200'], [], ['ips' => 'адреса', 'banner' => 'текст полосы']);
        $rules = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->ips) ?: [])));

        foreach ($rules as $r) {
            if (! filter_var(explode('/', $r)[0], FILTER_VALIDATE_IP)) {
                $this->addError('ips', "«{$r}» — не IP-адрес. Укажите адрес или сеть вида 192.168.0.0/24.");
                return;
            }
        }

        // Нельзя закрыть сайт от самого себя
        if ($this->enabled && $this->restrict) {
            $me = (string) request()->ip();
            $ok = collect($rules)->contains(fn ($r) => $r === $me || (str_contains($r, '/') && \Symfony\Component\HttpFoundation\IpUtils::checkIp($me, $r)));

            if (! $ok) {
                $this->addError('ips', "Ваш адрес {$me} не в списке: после сохранения вы потеряете доступ. Добавьте его.");
                return;
            }
        }

        SiteSettings::set('test_on', $this->enabled ? '1' : '0');
        SiteSettings::set('test_restrict', $this->restrict ? '1' : '0');
        SiteSettings::set('test_pay', $this->pay ? '1' : '0');
        SiteSettings::set('test_no2fa', $this->no2fa ? '1' : '0');
        SiteSettings::set('test_mail_log', $this->mailLog ? '1' : '0');
        SiteSettings::set('test_city_dialog', $this->cityDialog ? '1' : '0');
        SiteSettings::set('test_ips', implode("\n", $rules));
        SiteSettings::set('test_banner_on', $this->bannerOn ? '1' : '0');
        SiteSettings::set('test_banner', $this->banner);

        AdminAuditLog::create([
            'admin_id' => auth()->id(),
            'action' => 'test_mode',
            'subject_type' => 'settings',
            'subject_id' => '0',
            'details' => ['on' => $this->enabled, 'restrict' => $this->restrict, 'pay' => $this->pay, 'no2fa' => $this->no2fa, 'mail_log' => $this->mailLog, 'city_dialog' => $this->cityDialog, 'ips' => $rules, 'banner_on' => $this->bannerOn, 'banner' => $this->banner],
        ]);

        $this->ok($this->enabled ? 'Тестовый режим включён.' : 'Тестовый режим выключен, сайт работает как обычно.');
    }

    public function render()
    {
        return view('livewire.admin.test-mode', [
            'myIp' => (string) request()->ip(),
            'rkMissingTest' => Robokassa::missing(true),
            'rkMissingLive' => Robokassa::missing(false),
            'rkRefunds' => Robokassa::refundsConfigured(),
            'rkAlgo' => Robokassa::algo(),
            'rkDriver' => \App\Support\PaymentDriver::name(),
            'rkRecent' => GatewayPayment::latest('id')->limit(15)->get(),
        ]);
    }
}
