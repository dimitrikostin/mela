<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Support\ComingSoonPalettes;
use App\Support\SiteSettings;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Сайт-заглушка')]
class ComingSoon extends Component
{
    use RequiresAdmin, Flashes;

    public bool $enabled = false;
    public string $launch = '';
    public string $ips = '';
    public bool $ipFull = false;
    public string $palette = 'cream';
    /** @var array<string,string> */
    public array $custom = [];

    public function mount(): void
    {
        $this->enabled = SiteSettings::comingSoonOn();
        $this->launch = (string) SiteSettings::get('coming_soon_launch', '');
        $this->ips = implode("\n", SiteSettings::comingSoonIps());
        $this->ipFull = SiteSettings::get('coming_soon_ip_full') === '1';
        $this->palette = ComingSoonPalettes::selected();
        $this->custom = ComingSoonPalettes::custom();
    }

    public function pick(string $slug): void
    {
        if ($slug === 'custom' || isset(ComingSoonPalettes::all()[$slug])) {
            $this->palette = $slug;
        }
    }

    /** Взять цвета готовой гаммы за основу своей. */
    public function copyToCustom(): void
    {
        $src = $this->palette === 'custom' ? $this->custom : (ComingSoonPalettes::all()[$this->palette]['vars'] ?? ComingSoonPalettes::cream());
        $this->custom = ComingSoonPalettes::sanitize($src);
        $this->palette = 'custom';
    }

    public function addMyIp(): void
    {
        $ip = (string) request()->ip();
        $current = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->ips) ?: [])));

        if (! in_array($ip, $current, true)) {
            $current[] = $ip;
        }

        $this->ips = implode("\n", $current);
    }

    public function save(): void
    {
        $this->validate([
            'launch' => 'nullable|string|max:80',
            'ips' => 'nullable|string|max:2000',
        ], [], ['launch' => 'срок запуска', 'ips' => 'адреса']);

        $rules = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->ips) ?: [])));
        foreach ($rules as $r) {
            if (! filter_var(explode('/', $r)[0], FILTER_VALIDATE_IP)) {
                $this->addError('ips', "«{$r}» — не IP-адрес. Укажите адрес или сеть вида 192.168.0.0/24.");
                return;
            }
        }

        // Защита от блокировки себя: включая заглушку, администратор должен остаться со входом в /admin
        if ($this->enabled && ! SiteSettings::ipInRules((string) request()->ip(), $rules)) {
            $this->addError('ips', 'Добавьте свой IP ('.request()->ip().') в список, иначе после включения вы не сможете войти в админку. Вошедший администратор пройдёт, но вход с нового устройства будет закрыт.');
            return;
        }

        SiteSettings::set('coming_soon_on', $this->enabled ? '1' : '0');
        SiteSettings::set('coming_soon_launch', trim($this->launch) ?: null);
        SiteSettings::set('coming_soon_ips', implode("\n", $rules));
        SiteSettings::set('coming_soon_ip_full', $this->ipFull ? '1' : '0');
        $this->custom = ComingSoonPalettes::sanitize($this->custom);
        SiteSettings::set('coming_soon_palette', $this->palette === 'custom' || isset(ComingSoonPalettes::all()[$this->palette]) ? $this->palette : ComingSoonPalettes::DEFAULT);
        SiteSettings::set('coming_soon_custom', json_encode($this->custom));

        $this->ok($this->enabled
            ? 'Сайт-заглушка включена: все посетители видят одностраничник.'.(SiteSettings::maintenanceOn() ? ' Сейчас включён и режим техработ, он показывается раньше.' : '')
            : 'Сайт-заглушка выключена, сайт доступен всем.');
    }

    public function render()
    {
        $custom = ComingSoonPalettes::sanitize($this->custom);
        $previewQuery = ['p' => $this->palette] + ($this->palette === 'custom' ? ['c' => implode(',', array_map(fn ($c) => ltrim($c, '#'), $custom))] : []);

        return view('livewire.admin.coming-soon', ['palettes' => ComingSoonPalettes::all(), 'keys' => ComingSoonPalettes::KEYS, 'previewUrl' => route('admin.coming-soon.preview', $previewQuery + ['v' => substr(md5(json_encode($previewQuery)), 0, 6)], false), 'myIp' => (string) request()->ip(), 'maintenanceOn' => SiteSettings::maintenanceOn()]);
    }
}
