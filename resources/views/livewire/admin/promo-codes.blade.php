<div>
    @include('admin._nav', ['active' => 'promo'])
    <h1>Промокоды</h1>
    @include('partials.flash')
    @unless(\App\Support\Features::promo())
        <div class="alert alert-warn small">Промокоды выключены: на сайте нет полей для кода, скидки не применяются. Включить можно в разделе <a href="{{ route('admin.features') }}">«Функции сайта»</a>.</div>
    @endunless
    <fieldset class="feature-off" @disabled(! \App\Support\Features::promo())>

    <div class="card" style="max-width:820px">
        <h3 style="margin-top:0">Новый промокод</h3>
        <form wire:submit="create">
            <div class="grid grid-2">
                <div class="field">
                    <label for="pc">Код</label>
                    <div style="display:flex;gap:8px"><input id="pc" class="input" wire:model="code" maxlength="40" placeholder="SPRING25"><button type="button" class="btn btn-outline" wire:click="generate">Сгенерировать</button></div>
                    @error('code')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="ps">На какие тарифы</label>
                    <select id="ps" class="input" wire:model="scope"><option value="all">Все тарифы</option><option value="plan">Тарифы вакансий</option><option value="executor">Тарифы исполнителей</option></select>
                </div>
                <div class="field">
                    <label for="pt">Скидка</label>
                    <div style="display:flex;gap:8px">
                        <select id="pt" class="input" style="max-width:180px" wire:model="type"><option value="percent">В процентах (%)</option><option value="fixed">Суммой (₽)</option></select>
                        <input class="input" wire:model="value" inputmode="decimal" placeholder="{{ $type === 'percent' ? '20' : '300' }}">
                    </div>
                    @error('value')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="pm">Тип</label>
                    <select id="pm" class="input" wire:model.live="mode"><option value="reusable">Для всех, многоразовый (каждый пользователь по одному разу)</option><option value="personal">Персональный, одноразовый (для одного пользователя)</option></select>
                </div>
                @if($mode === 'personal')
                    <div class="field">
                        <label for="pe">Почта пользователя</label>
                        <input id="pe" class="input" type="email" wire:model="email" placeholder="user@example.ru">
                        @error('email')<p class="err">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div class="field">
                        <label for="pu">Лимит применений (необязательно)</label>
                        <input id="pu" class="input" type="number" min="1" wire:model="maxUses" placeholder="Без лимита">
                        @error('maxUses')<p class="err">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="field"><label for="p1">Действует с</label><input id="p1" class="input" type="datetime-local" wire:model="startsAt">@error('startsAt')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="p2">Действует до</label><input id="p2" class="input" type="datetime-local" wire:model="endsAt">@error('endsAt')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="field"><label for="pn">Заметка для себя</label><input id="pn" class="input" wire:model="note" maxlength="200" placeholder="Например: акция для партнёров"></div>
            <p class="muted small">Скидка считается от цены тарифа; платёж не может стать меньше 1 ₽. Код считается использованным после оплаты, а не при выборе тарифа.</p>
            <button class="btn btn-primary" type="submit">Создать</button>
        </form>
    </div>

    <div class="table-wrap" style="margin-top:24px">
        <table class="table">
            <thead><tr><th>Код</th><th>Скидка</th><th>Тарифы</th><th>Тип</th><th>Срок</th><th>Применён</th><th>Статус</th><th></th></tr></thead>
            <tbody>
            @forelse($codes as $c)
                <tr wire:key="c{{ $c->id }}">
                    <td><b>{{ $c->code }}</b>@if($c->note)<div class="muted small">{{ $c->note }}</div>@endif</td>
                    <td>{{ $c->valueLabel() }}</td>
                    <td>{{ $c->scopeLabel() }}</td>
                    <td>{{ $c->mode === 'personal' ? 'Персональный: '.($c->user?->email ?? '—') : 'Для всех' }}</td>
                    <td class="small">{{ $c->starts_at?->format('d.m.Y H:i') ?? '—' }} → {{ $c->ends_at?->format('d.m.Y H:i') ?? 'без срока' }}</td>
                    <td>{{ $c->used_count }}@if($c->max_uses && $c->mode !== 'personal') / {{ $c->max_uses }}@endif</td>
                    <td>{{ $c->stateLabel() }}</td>
                    <td style="white-space:nowrap">
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="toggle('{{ $c->id }}')">{{ $c->is_active ? 'Выключить' : 'Включить' }}</button>
                        @if($c->used_count === 0)<button type="button" class="btn btn-ghost btn-sm" wire:click="remove('{{ $c->id }}')" data-confirm="Удалить промокод?">Удалить</button>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">Промокодов пока нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</fieldset>
</div>
