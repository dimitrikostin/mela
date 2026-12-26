<div>
    @include('admin._nav', ['active' => 'deleted-users'])
    <h1>Удалённые пользователи</h1>
    @include('partials.flash')
    <p class="muted">Пользователи, которые удалили аккаунт сами. На сайте их нет, в базе данные хранятся в отключённом виде. Здесь можно скачать все данные пользователя для хранения и затем уничтожить их полностью: не позднее 30 дней со дня обращения (отзыва согласия). При уничтожении платежи, заявления на возврат и согласия сохраняются без имени и почты (5 и 3 года), а пользователю уходит письмо об уничтожении.</p>

    <div class="row" style="margin-bottom:18px">
        {{-- Каждый выпадающий список в своей обёртке: скрипт оформления (dropdown.js) вставляет рядом с ним свой элемент, и без обёртки Livewire пересоздаёт поле поиска, а фокус пропадает. --}}
        <span style="display:contents"><select class="input" wire:model.live="filter">
            <option value="all">Все</option>
            <option value="not_exported">Данные не скачивал</option>
            <option value="exported">Данные скачивал</option>
        </select></span>
        <input class="input" type="search" placeholder="Почта или имя" wire:key="search-deleted-users" wire:model.live.debounce.400ms="search">
    </div>

    @if($users->count())
    <div class="table-wrap"><table>
        <thead><tr><th>Пользователь</th><th>Что было</th><th>Удалил аккаунт</th><th>Скачал свои данные</th><th></th></tr></thead>
        <tbody>
        @foreach($users as $u)
            @php($c = $companies[$u->id] ?? null)
            @php($p = $profiles[$u->id] ?? null)
            <tr wire:key="du{{ $u->id }}">
                <td>{{ $c?->name ?: $u->name }} <span class="sub" style="display:block">{{ $u->email }}</span></td>
                <td class="small">
                    @if($c)Компания, вакансий: {{ (int) ($vacancyCounts[$c->id] ?? 0) }}<br>@endif
                    @if($p)Исполнитель, услуг: {{ (int) ($serviceCounts[$p->id] ?? 0) }}<br>@endif
                    @if(! $c && ! $p){{ $u->role === 'executor' ? 'Исполнитель' : 'Заказчик' }}@endif
                </td>
                <td>{{ $u->self_deleted_at->format('d.m.Y H:i') }}</td>
                <td>@if($u->data_exported_at)<span class="badge badge-ok">да</span> {{ $u->data_exported_at->format('d.m.Y') }}@if($u->data_export_count > 1) <span class="muted small">({{ $u->data_export_count }} р.)</span>@endif @else<span class="badge badge-warn">нет</span>@endif</td>
                <td style="white-space:nowrap">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.deleted-users.export', $u->id) }}">Скачать данные</a>
                    <button type="button" class="btn btn-danger btn-sm" wire:click="startDestroy('{{ $u->id }}')">Уничтожить</button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $users->links() }}
    @else
        <div class="card"><p class="muted" style="text-align:center;margin:0">Удалённых пользователей нет.</p></div>
    @endif

    @if($target)
        <div class="card" style="border-color:var(--danger,#c0392b)" wire:key="destroy{{ $target->id }}">
            <h3 style="margin-top:0">Уничтожить аккаунт {{ $target->email }}</h3>
            <p class="small">Будут безвозвратно удалены: аккаунт, почта, компания, вакансии, услуги, работы, изображения, заявки, заказы, платежи, подписки, отзывы автора, обращения в поддержку, избранное и уведомления. Рейтинги исполнителей, получивших отзывы от этого пользователя, пересчитаются.</p>
            <p class="small">У собеседников переписка <b>останется</b>, пользователь в ней будет показан как «Удалённый аккаунт». Журналы доступа сохранятся без привязки к человеку. Для бухгалтерии останется сводка по платежам (номер, дата, суммы) без имени и почты.</p>
            @if(! $target->data_exported_at)<div class="alert alert-warn small">Сам пользователь свои данные не скачивал. Если они нужны для хранения, сначала нажмите «Скачать данные».</div>@endif
            <div style="max-width:420px">
                <x-input req label="Введите почту пользователя для подтверждения" name="confirmEmail" wire:model="confirmEmail" autocomplete="off" />
                <x-textarea label="Заметка в журнал (необязательно)" name="note" wire:model="note" style="min-height:70px" />
            </div>
            <div class="actions">
                <button type="button" class="btn btn-danger" wire:click="destroyAccount" wire:loading.attr="disabled" data-confirm="Уничтожить данные навсегда? Это действие необратимо.">Уничтожить навсегда</button>
                <button type="button" class="btn btn-ghost" wire:click="cancelDestroy">Отмена</button>
            </div>
        </div>
    @endif

    @if($destroyed->count())
        <h3 style="margin-top:28px">Уничтожено (сводка для учёта)</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Когда</th><th>Роль</th><th>Скачал данные</th><th>Платежей</th><th>Оплачено</th><th>Возвращено</th><th>Письмо</th><th>Заметка</th></tr></thead>
            <tbody>
            @foreach($destroyed as $d)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($d->destroyed_at)->format('d.m.Y H:i') }}</td>
                    <td>{{ $d->had_company ? 'Компания' : ($d->had_executor_profile ? 'Исполнитель' : 'Заказчик') }}</td>
                    <td>{{ $d->data_was_exported ? 'да' : 'нет' }}</td>
                    <td>{{ count(json_decode($d->payments ?: '[]', true) ?: []) }}</td>
                    <td>{{ \App\Support\Money::format((int) $d->paid_kopecks) }}</td>
                    <td>{{ \App\Support\Money::format((int) $d->refunded_kopecks) }}</td>
                    <td>{{ ($d->notified ?? false) ? 'отправлено' : 'нет' }}</td>
                    <td class="small">{{ $d->note }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
