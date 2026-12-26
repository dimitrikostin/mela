<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Services\ExecutorPhotoService;
use App\Support\SiteSettings;
use App\Support\Welcome;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Приветственное окно')]
class WelcomePopup extends Component
{
    use RequiresAdmin, Flashes, WithFileUploads;

    public bool $enabled = false;
    public string $title = '';
    public string $text = '';
    public string $btnText = '';
    public string $btnUrl = '';
    public bool $reshow = false;
    public $image = null;

    public function mount(): void
    {
        $this->enabled = Welcome::on();
        $this->title = Welcome::title();
        $this->text = Welcome::text();
        $this->btnText = Welcome::buttonText();
        $this->btnUrl = Welcome::buttonUrl();
    }

    public function save(ExecutorPhotoService $photos): void
    {
        $this->validate([
            'title' => 'nullable|string|max:120',
            'text' => 'nullable|string|max:1500',
            'btnText' => 'nullable|string|max:40',
            'btnUrl' => ['nullable', 'string', 'max:300', 'regex:~^(/[^\s]*|https?://[^\s]+)$~'],
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'btnUrl.regex' => 'Адрес: начинается с «/» (страница сайта, например /register) или с https://.',
            'image.mimes' => 'Изображение: JPG, PNG или WebP.', 'image.max' => 'Файл не больше 4 МБ.', 'image.uploaded' => 'Файл не загрузился, попробуйте ещё раз.',
        ], ['title' => 'заголовок', 'text' => 'текст', 'btnText' => 'текст кнопки', 'btnUrl' => 'адрес кнопки']);

        if ($this->btnText !== '' && $this->btnUrl === '') {
            $this->addError('btnUrl', 'Укажите, куда ведёт кнопка, или очистите текст кнопки.');
            return;
        }

        if ($this->enabled && trim($this->title) === '' && trim($this->text) === '' && ! $this->image && ! SiteSettings::get('welcome_image')) {
            $this->addError('title', 'Для включения добавьте хотя бы заголовок, текст или изображение.');
            return;
        }

        $disk = config('slonj.media.disk');

        if ($this->image) {
            try {
                $path = $photos->storeScaled($this->image->getRealPath(), $disk, 'site/welcome', 1200, 'public');
            } catch (\DomainException $e) {
                $this->addError('image', $e->getMessage());
                return;
            }

            if ($old = SiteSettings::get('welcome_image')) {
                Storage::disk($disk)->delete($old);
            }

            SiteSettings::set('welcome_image', $path);
            $this->image = null;
            $this->reshow = true; // новая картинка — это новое сообщение
        }

        $changed = trim($this->title) !== Welcome::title() || trim($this->text) !== Welcome::text();

        SiteSettings::set('welcome_title', trim($this->title));
        SiteSettings::set('welcome_text', trim($this->text));
        SiteSettings::set('welcome_btn_text', trim($this->btnText));
        SiteSettings::set('welcome_btn_url', trim($this->btnUrl));
        SiteSettings::set('welcome_on', $this->enabled ? '1' : '0');

        if ($this->reshow || ($changed && ! SiteSettings::get('welcome_ver'))) {
            SiteSettings::set('welcome_ver', (string) now()->timestamp);
        }

        $this->reshow = false;
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'welcome.save', 'subject_type' => 'site', 'subject_id' => 'welcome', 'details' => ['enabled' => $this->enabled]]);
        $this->ok($this->enabled ? 'Сохранено. Окно показывается гостям на главной странице при первом визите.' : 'Сохранено. Окно выключено, посетители его не увидят.');
    }

    public function removeImage(): void
    {
        if ($old = SiteSettings::get('welcome_image')) {
            Storage::disk(config('slonj.media.disk'))->delete($old);
        }

        SiteSettings::set('welcome_image', null);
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

        return view('livewire.admin.welcome-popup', ['saved' => Welcome::imageUrl(), 'previewUrl' => $preview ?: Welcome::imageUrl()]);
    }
}
