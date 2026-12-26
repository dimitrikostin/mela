<div>
    @include('cabinet._nav', ['active' => 'company'])
    <h1>Профиль компании</h1>
    @include('partials.flash')

    <div class="alert alert-warn small">Если компания уже одобрена и вы меняете данные, вакансии продолжают показываться. Администратор просмотрит изменения и, если что-то не подойдёт (например, неверные или недопустимые сведения), вернёт прежние значения и сообщит причину.</div>

    <div class="card">
        <dl class="kv">
            <dt>Название</dt><dd>{{ $company->name }}</dd>
            <dt>Тип</dt><dd>{{ $company->typeLabel() }}</dd>
            <dt>Сфера</dt><dd>{{ $company->industryLabel() }}</dd>
            <dt>ИНН</dt><dd>{{ $company->inn }}</dd>
            <dt>Статус</dt><dd><span class="badge {{ $company->badgeClass() }}">{{ $company->statusLabel() }}</span></dd>
        </dl>
        <p class="muted small" style="margin-top:12px">Название, тип и ИНН меняются через администратора платформы.</p>
    </div>

    <div class="card">
        <h3 style="margin-top:0">Логотип</h3>
        <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
            @if($company->logoPreviewUrl())<img src="{{ $company->logoPreviewUrl() }}" alt="Логотип" style="max-height:56px;max-width:140px;border:1px solid var(--border);padding:4px;background:#fff">@if($company->logo_pending)<span class="badge badge-warn">на проверке</span>@endif @else<span class="muted small">Логотипа пока нет</span>@endif
            <div>
                <input x-data x-on:livewire-upload-start="$wire.clearUploadErrors()" type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp">
                <div wire:loading wire:target="logo" class="muted small">Загружаю…</div>
                @error('logo')<p class="err">{{ $message }}</p>@enderror
            </div>
            @if($logo)<button type="button" class="btn btn-primary btn-sm" wire:click="uploadLogo">Сохранить логотип</button>@endif
            @if($company->logo_path)<button type="button" class="btn btn-ghost btn-sm" wire:click="removeLogo" data-confirm="Удалить логотип?">Удалить</button>@endif
        </div>
        <p class="muted small" style="margin:10px 0 0">Необязательно. Маленький логотип показывается рядом с вашими вакансиями на главной и в списках. Квадратные или горизонтальные изображения смотрятся лучше всего.</p>
    </div>

    @if(in_array($company->verification_status, ['draft', 'rejected'], true))
        <div class="card" style="margin-bottom:16px;border-color:var(--primary)">
            <h3 style="margin-top:0">{{ $company->verification_status === 'rejected' ? 'Исправьте данные и отправьте на повторную проверку' : 'Заполните профиль и отправьте компанию на проверку' }}</h3>
            <p class="muted small" style="margin:0 0 12px">Администратор получит уведомление только после отправки, поэтому сначала внесите все данные: описание, сайт, город и логотип. Для отправки нужны подтверждённая почта и описание от 50 знаков.</p>
            <button type="button" class="btn btn-primary" wire:click="submitForReview" wire:loading.attr="disabled">{{ $company->verification_status === 'rejected' ? 'Отправить повторно' : 'Отправить на проверку' }}</button>
        </div>
    @endif

    <form wire:submit="save" class="card">
        <x-textarea label="Краткое описание компании" name="description" wire:model="description" style="min-height:120px" />
        <div class="row">
            <x-input label="Сайт" name="website" type="text" inputmode="url" wire:model="website" placeholder="example.ru" />
            <x-input label="Год основания" name="founded_year" type="number" min="1800" max="{{ date('Y') }}" wire:model="founded_year" />
        </div>
        <div class="row">
            <x-input label="Город" name="city" wire:model="city" />
            <x-input label="Адрес" name="address" wire:model="address" />
        </div>
        <div class="row">
            <x-input label="Телефон" name="phone" wire:model="phone" />
            <x-input label="Контактный email" name="contact_email" type="email" wire:model="contact_email" />
        </div>
        <button class="btn btn-primary" type="submit">Сохранить</button>
    </form>
</div>
