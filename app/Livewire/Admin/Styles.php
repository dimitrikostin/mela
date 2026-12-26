<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Services\ExecutorPhotoService;
use App\Support\Hero;
use App\Support\Logo;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Оформление: логотипы, изображение в шапке и цвета писем с предпросмотром шаблонов.
 * Темы сайта не настраиваются: их две — «Неон» (по умолчанию) и «Неон тёмная».
 */
#[Title('Оформление')]
class Styles extends Component
{
    use RequiresAdmin, Flashes, WithFileUploads;

    public bool $heroOn = false;
    public string $heroUrl = '';
    public string $heroMode = 'cover';
    public int $heroOverlay = 70;
    public $heroImage = null;

    public $logoHeader = null;
    public $logoFooter = null;
    public $logoDoc = null;
    public int $logoDocH = 56;
    public int $logoHeaderH = 36;
    public int $logoFooterH = 96;

    public string $mailPreviewT = 'verify';

    public function mount(): void
    {
        $this->logoHeaderH = Logo::height('header');
        $this->logoFooterH = Logo::height('footer');
        $this->logoDocH = Logo::height('doc');
        $this->heroOn = SiteSettings::get('hero_on') === '1';
        $this->heroUrl = (string) SiteSettings::get('hero_url', '');
        $this->heroMode = (string) SiteSettings::get('hero_mode', 'cover');
        $this->heroOverlay = max(30, min(90, (int) SiteSettings::get('hero_overlay', 70)));
    }

    public function saveHero(ExecutorPhotoService $photos): void
    {
        $this->heroUrl = trim($this->heroUrl);
        $this->validate([
            'heroMode' => 'required|in:'.implode(',', array_keys(Hero::MODES)),
            'heroOverlay' => 'required|integer|min:30|max:90',
            'heroImage' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:6144',
            'heroUrl' => 'nullable|string|max:500',
        ], ['heroImage.mimes' => 'Изображение: JPG, PNG или WebP.', 'heroImage.max' => 'Файл не больше 6 МБ.', 'heroImage.uploaded' => 'Файл не загрузился, попробуйте ещё раз.'], ['heroOverlay' => 'плотность заливки', 'heroUrl' => 'ссылка']);

        if ($this->heroUrl !== '' && ! Hero::safe($this->heroUrl)) {
            $this->addError('heroUrl', 'Нужна прямая ссылка на файл, начинающаяся с https://, без пробелов, кавычек и скобок.');

            return;
        }

        if ($this->heroImage) {
            $disk = config('slonj.media.disk');
            try {
                $path = $photos->storeScaled($this->heroImage->getRealPath(), $disk, 'site/hero', 2000, 'public');
            } catch (\DomainException $e) {
                $this->addError('heroImage', $e->getMessage());

                return;
            }

            if ($old = SiteSettings::get('hero_image')) {
                Storage::disk($disk)->delete($old);
            }

            SiteSettings::set('hero_image', $path);
            $this->heroImage = null;
            $this->heroUrl = ''; // загруженный файл заменяет ссылку
        }

        if ($this->heroOn && $this->heroUrl === '' && ! SiteSettings::get('hero_image')) {
            $this->addError('heroUrl', 'Для включения укажите ссылку на изображение или загрузите файл.');

            return;
        }

        SiteSettings::set('hero_on', $this->heroOn ? '1' : '0');
        SiteSettings::set('hero_url', $this->heroUrl !== '' ? $this->heroUrl : null);
        SiteSettings::set('hero_mode', $this->heroMode);
        SiteSettings::set('hero_overlay', (string) $this->heroOverlay);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'hero.save', 'subject_type' => 'site', 'subject_id' => 'hero',
            'details' => ['on' => $this->heroOn, 'mode' => $this->heroMode, 'url' => $this->heroUrl !== '']]);
        $this->ok($this->heroOn ? 'Сохранено. Изображение показывается в шапке главной и разделов вакансий, услуг и заявок.' : 'Сохранено. Изображение в шапке выключено.');
    }

    public function removeHeroImage(): void
    {
        if ($old = SiteSettings::get('hero_image')) {
            Storage::disk(config('slonj.media.disk'))->delete($old);
        }

        SiteSettings::set('hero_image', null);
        $this->heroImage = null;
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'hero.remove', 'subject_type' => 'site', 'subject_id' => 'hero', 'details' => []]);
        $this->ok('Загруженный файл удалён.');
    }

    public function saveLogos(): void
    {
        $h = Logo::SLOTS['header'];
        $f = Logo::SLOTS['footer'];
        $d = Logo::SLOTS['doc'];
        // Тип проверяет Logo::store по содержимому файла (mime для SVG на разных серверах определяется по-разному)
        $file = 'nullable|file|max:'.Logo::MAX_KB;
        $this->validate([
            'logoHeader' => $file,
            'logoFooter' => $file,
            'logoDoc' => $file,
            'logoDocH' => 'required|integer|min:'.$d['min'].'|max:'.$d['max'],
            'logoHeaderH' => 'required|integer|min:'.$h['min'].'|max:'.$h['max'],
            'logoFooterH' => 'required|integer|min:'.$f['min'].'|max:'.$f['max'],
        ], [
            'logoHeader.max' => 'Файл не больше 1 МБ.', 'logoFooter.max' => 'Файл не больше 1 МБ.', 'logoDoc.max' => 'Файл не больше 1 МБ.',
        ], ['logoHeaderH' => 'высота в шапке', 'logoFooterH' => 'высота в подвале', 'logoDocH' => 'высота в документах']);

        foreach (['header' => 'logoHeader', 'footer' => 'logoFooter', 'doc' => 'logoDoc'] as $slot => $prop) {
            if (! $this->{$prop}) {
                continue;
            }
            if (! in_array(strtolower((string) $this->{$prop}->getClientOriginalExtension()), ['png', 'svg'], true)) {
                $this->addError($prop, 'Нужен файл PNG или SVG.');

                return;
            }
            try {
                Logo::store($slot, $this->{$prop});
            } catch (\DomainException $e) {
                $this->addError($prop, $e->getMessage());

                return;
            }
            $this->{$prop} = null;
        }

        SiteSettings::set('logo_header_h', (string) $this->logoHeaderH);
        SiteSettings::set('logo_footer_h', (string) $this->logoFooterH);
        SiteSettings::set('logo_doc_h', (string) $this->logoDocH);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'logo.save', 'subject_type' => 'site', 'subject_id' => 'logo',
            'details' => ['header' => (bool) SiteSettings::get('logo_header'), 'footer' => (bool) SiteSettings::get('logo_footer'), 'doc' => (bool) SiteSettings::get('logo_doc')]]);
        $this->ok('Логотипы сохранены.');
    }

    public function removeLogo(string $slot): void
    {
        abort_unless(isset(Logo::SLOTS[$slot]), 404);
        Logo::remove($slot);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'logo.remove', 'subject_type' => 'site', 'subject_id' => 'logo', 'details' => ['slot' => $slot]]);
        $this->ok('Логотип удалён: на его месте снова текст мела.рф.');
    }

    public function render()
    {
        $preview = null;
        if ($this->heroImage) {
            try {
                $preview = $this->heroImage->temporaryUrl();
            } catch (\Throwable) {
                $preview = null;
            }
        }

        $saved = SiteSettings::get('hero_image');
        $savedUrl = $saved ? Storage::disk(config('slonj.media.disk'))->url($saved) : null;
        $typed = Hero::safe(trim($this->heroUrl));

        $logoPreview = [];
        foreach (['header' => 'logoHeader', 'footer' => 'logoFooter', 'doc' => 'logoDoc'] as $slot => $prop) {
            $tmp = null;
            // Предпросмотр нового файла — только PNG: SVG до проверки в браузер не отдаём
            if ($this->{$prop} && strtolower((string) $this->{$prop}->getClientOriginalExtension()) === 'png') {
                try {
                    $tmp = $this->{$prop}->temporaryUrl();
                } catch (\Throwable) {
                    $tmp = null;
                }
            }
            $logoPreview[$slot] = $tmp ?: Logo::url($slot);
        }

        return view('livewire.admin.styles', [
            'logoPreview' => $logoPreview,
            'mailHtml' => (function () {
                try {
                    return \App\Http\Controllers\MailPreviewController::html($this->mailPreviewT);
                } catch (\Throwable $e) {
                    report($e);

                    return '<p style="font:14px sans-serif;color:#b3362b;padding:20px">Письмо не собралось: '.e($e->getMessage()).'</p>';
                }
            })(),
            'logoSaved' => ['header' => Logo::url('header'), 'footer' => Logo::url('footer'), 'doc' => Logo::url('doc')],
            'heroSaved' => $savedUrl,
            'heroPreview' => $preview ?: ($typed ?: $savedUrl),
            'heroEnv' => trim((string) config('slonj.hero.url')) ?: null,
            'heroLive' => Hero::url(),
            'heroSource' => Hero::source(),
        ]);
    }
}
