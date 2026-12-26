<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Support\Seo as SeoSupport;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;
use Livewire\Component;

/** SEO: заголовки и описания главных страниц, код Яндекс Вебмастера, состояние индексации. */
#[Title('SEO')]
class Seo extends Component
{
    use RequiresAdmin, Flashes;

    /** @var array<string, array{title:string,description:string,keywords:string}> пусто — значение по умолчанию */
    public array $texts = [];
    public string $verification = '';

    public function mount(): void
    {
        foreach (array_keys((array) config('seo.pages')) as $k) {
            foreach (['title', 'description', 'keywords'] as $f) {
                $this->texts[$k][$f] = (string) SiteSettings::get("seo.{$k}.{$f}", '');
            }
        }
        $this->verification = (string) SiteSettings::get('seo.yandex_verification', '');
    }

    public function save(): void
    {
        $this->validate([
            'texts.*.title' => 'nullable|string|max:120',
            'texts.*.description' => 'nullable|string|max:250',
            'texts.*.keywords' => 'nullable|string|max:250',
            'verification' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]*$/'],
        ], ['verification.regex' => 'Код из Вебмастера: только буквы, цифры, «-» и «_» (значение content из мета-тега).'],
            ['texts.*.title' => 'заголовок', 'texts.*.description' => 'описание', 'texts.*.keywords' => 'ключевые слова', 'verification' => 'код']);

        foreach (array_keys((array) config('seo.pages')) as $k) {
            foreach (['title', 'description', 'keywords'] as $f) {
                $v = trim((string) ($this->texts[$k][$f] ?? ''));
                SiteSettings::set("seo.{$k}.{$f}", $v === '' ? null : $v);
            }
        }
        SiteSettings::set('seo.yandex_verification', trim($this->verification) ?: null);
        Cache::forget('seo.sitemap');

        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'seo.save', 'subject_type' => 'site', 'subject_id' => 'seo', 'details' => []]);
        $this->ok('Сохранено. Пустые поля — текст по умолчанию.');
    }

    public function render()
    {
        return view('livewire.admin.seo', [
            'pages' => (array) config('seo.pages'),
            'host' => (string) config('seo.host'),
            'indexable' => ! \App\Support\TestMode::on(),
            'base' => SeoSupport::base(),
        ]);
    }
}
