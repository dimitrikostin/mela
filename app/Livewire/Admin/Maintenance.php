<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Services\ExecutorPhotoService;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Технические работы')]
class Maintenance extends Component
{
    use RequiresAdmin, Flashes, WithFileUploads;

    public bool $enabled = false;
    public string $until = '';   // datetime-local, по времени сайта (МСК)
    public string $ips = '';
    public string $message = '';
    public bool $ipFull = false;
    public bool $showUntil = true;
    public $image = null;

    public function mount(): void
    {
        $this->enabled = SiteSettings::maintenanceOn();
        $this->until = SiteSettings::maintenanceUntil()?->format('Y-m-d\TH:i') ?? '';
        $this->ips = implode("\n", SiteSettings::maintenanceIps());
        $this->ipFull = SiteSettings::get('maintenance_ip_full') === '1';
        $this->showUntil = SiteSettings::get('maintenance_show_until', '1') !== '0';
        $this->message = (string) SiteSettings::get('maintenance_message', '');
    }

    public function addMyIp(): void
    {
        $ip = (string) request()->ip();
        $list = SiteSettings::maintenanceIps();
        $current = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->ips) ?: [])));

        if (! in_array($ip, $current, true)) {
            $current[] = $ip;
        }

        $this->ips = implode("\n", $current);
    }

    public function save(ExecutorPhotoService $photos): void
    {
        $this->validate([
            'until' => 'nullable|date_format:Y-m-d\TH:i',
            'message' => 'nullable|string|max:300',
            'ips' => 'nullable|string|max:2000',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
        ], ['until.date_format' => 'Время указано неверно.', 'image.mimes' => 'Изображение: JPG, PNG или WebP.', 'image.max' => 'Файл не больше 4 МБ.', 'image.uploaded' => 'Файл не загрузился, попробуйте ещё раз.'], ['until' => 'время окончания', 'message' => 'текст', 'ips' => 'адреса']);

        $rules = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->ips) ?: [])));
        foreach ($rules as $r) {
            $ip = explode('/', $r)[0];
            if (! filter_var($ip, FILTER_VALIDATE_IP)) {
                $this->addError('ips', "«{$r}» — не IP-адрес. Укажите адрес или сеть вида 192.168.0.0/24.");
                return;
            }
        }

        if ($this->image) {
            $disk = config('slonj.media.disk');
            try {
                $path = $photos->storeScaled($this->image->getRealPath(), $disk, 'site/maintenance', 1200, 'public');
            } catch (\DomainException $e) {
                $this->addError('image', $e->getMessage());
                return;
            }
            if ($old = SiteSettings::get('maintenance_image')) {
                Storage::disk($disk)->delete($old);
            }
            SiteSettings::set('maintenance_image', $path);
            $this->image = null;
        }

        SiteSettings::set('maintenance_show_until', $this->showUntil ? '1' : '0');
        SiteSettings::set('maintenance_on', $this->enabled ? '1' : '0');
        SiteSettings::set('maintenance_until', $this->until ?: null);
        SiteSettings::set('maintenance_message', trim($this->message) ?: null);
        SiteSettings::set('maintenance_ip_full', $this->ipFull ? '1' : '0');
        SiteSettings::set('maintenance_ips', implode("\n", $rules));

        $this->ok($this->enabled ? 'Режим техработ включён: посетители видят заглушку.' : 'Режим техработ выключен, сайт доступен всем.');
    }

    public function removeImage(): void
    {
        if ($old = SiteSettings::get('maintenance_image')) {
            Storage::disk(config('slonj.media.disk'))->delete($old);
        }

        SiteSettings::set('maintenance_image', null);
        $this->image = null;
        $this->ok('Изображение удалено.');
    }

    public function render()
    {
        $preview = null;
        if ($this->image) {
            try {
                $preview = $this->image->temporaryUrl();
            } catch (\Throwable) {
                $preview = null;
            }
        }

        return view('livewire.admin.maintenance', ['myIp' => (string) request()->ip(), 'saved' => SiteSettings::maintenanceImageUrl(), 'previewUrl' => $preview ?: SiteSettings::maintenanceImageUrl()]);
    }
}
