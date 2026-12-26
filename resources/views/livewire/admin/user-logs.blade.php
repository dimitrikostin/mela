<div>
    @include('admin._nav', ['active' => 'logs'])
    <h1>Пользователи <span class="muted" style="font-size:1rem;font-weight:400">· {{ $total }}</span></h1>
    <p class="muted small">Все зарегистрированные пользователи: заказчики, исполнители и компании (без администраторов) — дата регистрации и последнего входа. Нажмите на пользователя, чтобы увидеть его профиль, услуги, заявки, вакансии и оплаты, а ниже — всё, что он делал: вход, покупки, возвраты, вакансии, услуги, работы, заявки, жалобы и другое.</p>

    <div class="card" style="margin-bottom:18px">
        <div class="row" style="gap:12px;flex-wrap:wrap;align-items:flex-end">
            <div class="field" style="margin:0;flex:1 1 320px;max-width:480px">
                <label for="search">Поиск: имя, почта, компания, ИНН или реф-номер услуги, заявки, вакансии</label>
                <input id="search" class="input" type="search" wire:key="search-user-logs" wire:model.live.debounce.500ms="search" placeholder="Начните вводить…">
            </div>
            <div class="field" style="margin:0">
                <label for="who">Кто</label>
                <select id="who" class="input" wire:model.live="who">
                    <option value="">Все</option><option value="customer">Заказчики</option><option value="executor">Исполнители</option><option value="company">Компании</option><option value="unverified">Почта не подтверждена</option>
                </select>
            </div>
            <div class="field" style="margin:0">
                <label for="sort">Сортировка</label>
                <select id="sort" class="input" wire:model.live="sort">
                    <option value="new">Сначала новые</option><option value="login">По последнему входу</option>
                </select>
            </div>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead><tr><th>Пользователь</th><th>Кто</th><th>Почта</th><th>Зарегистрирован</th><th>Последний вход</th><th></th></tr></thead>
            <tbody>
            @forelse($users as $u)
                @php
                    $title = $u->company?->name ?: ($u->executorProfile?->display_name ?: $u->name);
                    $kinds = array_filter([$u->company ? 'компания' : null, $u->executorProfile ? 'исполнитель' : null, ! $u->company && ! $u->executorProfile ? 'заказчик' : null]);
                @endphp
                <tr wire:key="u{{ $u->id }}">
                    <td><a href="{{ route('admin.logs.user', $u->id) }}"><b>{{ $title }}</b></a>@if($title !== $u->name) <span class="muted small">{{ $u->name }}</span>@endif</td>
                    <td>@foreach($kinds as $k)<span class="badge">{{ $k }}</span> @endforeach @if($u->deleted_at)<span class="badge badge-warn">удалён</span>@endif</td>
                    <td class="small">{{ $u->email }}@if(! $u->email_verified_at)<br><span class="badge badge-warn">не подтверждена</span>@endif</td>
                    <td class="small">{{ $u->created_at->format('d.m.Y H:i') }}</td>
                    <td class="small">@if($u->last_login_at){{ $u->last_login_at->format('d.m.Y H:i') }}<br><span class="muted">{{ $u->last_login_at->diffForHumans() }}</span>@else<span class="muted">не входил</span>@endif</td>
                    <td class="right"><a class="btn btn-ghost btn-sm" href="{{ route('admin.logs.user', $u->id) }}">Открыть</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Никого не нашли.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
