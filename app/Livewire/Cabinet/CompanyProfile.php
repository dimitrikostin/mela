<?php

namespace App\Livewire\Cabinet;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresCompany;
use App\Models\CompanyProfileChange;
use App\Services\AdminNotificationService;
use App\Services\ModerationService;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Профиль компании')]
class CompanyProfile extends Component
{
    use RequiresCompany, Flashes, WithFileUploads, \App\Livewire\Concerns\DropsMissingUploads;

    public $logo = null;

    public function uploadLogo(\App\Services\ExecutorPhotoService $photos): void
    {
        // Временный файл Livewire уже мог быть обработан или удалён (повторное нажатие «Сохранить»): тогда просто просим выбрать файл заново
        if ($this->logo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
            try {
                $exists = $this->logo->exists();
            } catch (\Throwable) {
                $exists = false;
            }

            if (! $exists) {
                $this->logo = null;
                $this->resetErrorBag('logo');
                $this->addError('logo', 'Файл уже обработан или не загрузился. Выберите логотип заново.');
                return;
            }
        }

        $this->validate(['logo' => 'required|file|mimes:jpg,jpeg,png,webp|max:3072'], [
            'logo.required' => 'Выберите файл.', 'logo.mimes' => 'Логотип — JPG, PNG или WebP.', 'logo.max' => 'Файл не больше 3 МБ.', 'logo.uploaded' => 'Файл не загрузился, попробуйте ещё раз.',
        ]);

        $company = $this->company();

        $hadLogo = (bool) $company->logo_path;

        try {
            $company->logo_path = $photos->storeLogo($this->logo->getRealPath(), $company->id, $company->logo_path);
        } catch (\DomainException $e) {
            $this->logo = null;
            $this->addError('logo', $e->getMessage());
            return;
        }

        $company->save();
        $company->logoAdded($hadLogo);
        $this->logo = null;
        $this->ok($company->logo_pending
            ? 'Логотип сохранён и отправлен на проверку. Он появится рядом с вакансиями после одобрения.'
            : 'Логотип сохранён: он показывается рядом с вакансиями.');
    }

    public function removeLogo(\App\Services\ExecutorPhotoService $photos): void
    {
        $company = $this->company();
        $photos->delete($company->logo_path);
        $company->logo_pending = false;
        $company->logo_path = null;
        $company->save();
        $this->ok('Логотип удалён.');
    }

    public string $description = '';
    public string $website = '';
    public string $city = '';
    public string $address = '';
    public $founded_year = '';
    public string $phone = '';
    public string $contact_email = '';

    public function mount(): void
    {
        $c = $this->company();
        $this->description = (string) $c->description;
        $this->website = (string) $c->website;
        $this->city = (string) $c->city;
        $this->address = (string) $c->address;
        $this->founded_year = $c->founded_year ?: '';
        $this->phone = (string) $c->phone;
        $this->contact_email = (string) $c->contact_email;
    }

    protected function rules(): array
    {
        return [
            'description' => 'nullable|string|max:2000',
            'website' => 'nullable|url:http,https|max:255',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'founded_year' => 'nullable|integer|min:1800|max:'.date('Y'),
            'phone' => 'nullable|string|max:32',
            'contact_email' => 'nullable|email|max:255',
        ];
    }

    public function save(): void
    {
        // Логотип выбран, но «Сохранить логотип» не нажали: сохраняем его вместе с данными
        if ($this->logo) {
            $this->uploadLogo(app(\App\Services\ExecutorPhotoService::class));

            if ($this->getErrorBag()->has('logo')) {
                return;
            }
        }

        $this->website = \App\Support\WebUrl::normalize($this->website);
        $data = array_map(fn ($v) => $v === '' ? null : $v, $this->validate());

        if ($data['founded_year'] !== null) {
            $data['founded_year'] = (int) $data['founded_year'];
        }

        $data['description'] = \App\Support\Profanity::clean($data['description'] ?? null);
        $this->description = (string) $data['description'];

        $company = $this->company();

        // Что именно изменилось (было → стало)
        $changes = [];
        foreach ($data as $field => $new) {
            $old = $company->{$field};

            if ((string) $old !== (string) $new) {
                $changes[$field] = ['old' => $old, 'new' => $new];
            }
        }

        if (! $changes) {
            $this->ok('Изменений нет — данные остались прежними.');
            return;
        }

        $company->update($data);

        // Пока компания не отправлена на проверку, админу ничего не показываем: он узнает об отправке отдельным уведомлением
        if (in_array($company->verification_status, ['draft', 'rejected'], true)) {
            $this->ok('Профиль сохранён. Когда всё заполнено, нажмите «Отправить на проверку» (или «Отправить повторно»).');

            return;
        }

        // Администратор получает запись с разницей. Пока он её не просмотрел, новые правки добавляются в ту же запись.
        $pending = CompanyProfileChange::where('company_id', $company->id)->whereNull('reviewed_at')->latest('id')->first();

        if ($pending) {
            $merged = $pending->changes;

            foreach ($changes as $field => $c) {
                $merged[$field] = ['old' => $merged[$field]['old'] ?? $c['old'], 'new' => $c['new']];
            }

            $merged = array_filter($merged, fn ($c) => (string) ($c['old'] ?? '') !== (string) ($c['new'] ?? ''));

            if ($merged) {
                $pending->update(['changes' => $merged]);
            } else {
                $pending->delete(); // всё вернули как было — смотреть нечего
            }
        } else {
            CompanyProfileChange::create(['company_id' => $company->id, 'changes' => $changes]);
        }

        $labels = collect(array_keys($changes))->map(fn ($f) => CompanyProfileChange::LABELS[$f] ?? $f)->all();

        // Подтверждённая компания остаётся подтверждённой: вакансии продолжают показываться, а администратор
        // просматривает правки в «Правках профилей» и при необходимости откатывает их (как у исполнителей).
        app(AdminNotificationService::class)->companyProfileChanged($company, $labels);

        $this->ok('Профиль сохранён. Изменения отправлены администратору на проверку.');
    }

    /** Отправить на проверку: после заполнения данных (первый раз) или после отказа. */
    public function submitForReview(): void
    {
        $this->save();

        $company = $this->company()->load('user');

        if (! in_array($company->verification_status, ['draft', 'rejected'], true)) {
            return;
        }

        if (! $company->user->hasVerifiedEmail()) {
            $this->fail('Сначала подтвердите почту по ссылке из письма, затем отправьте компанию на проверку.');

            return;
        }

        if (mb_strlen(trim((string) $company->description)) < 50) {
            $this->fail('Добавьте краткое описание компании (не меньше 50 знаков): по нему мы понимаем, чем вы занимаетесь.');

            return;
        }

        app(ModerationService::class)->submitCompany($company);

        $this->ok('Компания отправлена на проверку. Мы сообщим о результате.');
    }

    protected function scrollsOnFlash(): bool
    {
        return true;
    }

    public function render()
    {
        return view('livewire.cabinet.company-profile', ['company' => $this->company()->load('type', 'industry')]);
    }
}
