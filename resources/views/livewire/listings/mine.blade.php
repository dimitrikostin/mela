<div class="narrow" style="max-width: 980px">
    <div class="row" style="margin-bottom: 10px">
        <h1 style="margin: 0">Мои объявления</h1>
        <span class="spacer"></span>
        <a href="{{ route('favorites') }}" class="btn btn-ghost">♡ Избранное</a>
        <a href="{{ route('searches') }}" class="btn btn-ghost">🔔 Поиски</a>
        <a href="{{ route('listings.create') }}" class="btn btn-accent">＋ Новое</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost">Выйти</button></form>
    </div>

    <div class="tabs">
        <button type="button" wire:click="setTab('active')" class="{{ $tab === 'active' ? 'is-active' : '' }}">Активные · {{ $activeCount }}</button>
        <button type="button" wire:click="setTab('archived')" class="{{ $tab === 'archived' ? 'is-active' : '' }}">Архив · {{ $archivedCount }}</button>
    </div>

    @forelse ($listings as $l)
        <div class="my-item" wire:key="my-{{ $l->id }}">
            <a href="{{ $l->url() }}" class="my-item__img">
                @if ($l->cover)
                    <img src="{{ $l->cover->url('sm') }}" alt="" loading="lazy">
                @elseif ($l->images_count)
                    ⏳
                @else
                    {{ \App\Models\Category::rootIcon($l->cachedCategory()) }}
                @endif
            </a>
            <div>
                <a href="{{ $l->url() }}"><b>{{ $l->title }}</b></a>
                <div style="font-weight: 700">{{ $l->priceLabel() }}</div>
                <div class="muted small">
                    {{ $l->city->name }} · 👁 {{ $l->views }} · ❤️ {{ $l->favorited_by_count }} ·
                    поднято {{ $l->bumped_at->diffForHumans() }}
                </div>
                <div class="row" style="margin-top: 6px">
                    @if ($l->isVip()) <span class="badge badge--vip">VIP до {{ $l->vip_until->format('d.m') }}</span> @endif
                    @if ($l->isTop()) <span class="badge badge--top">ТОП до {{ $l->promoted_until->format('d.m') }}</span> @endif
                </div>
            </div>
            <div class="my-item__actions">
                @if ($l->status === 'active')
                    <a href="{{ route('listings.promote', $l) }}" class="btn btn-accent btn-sm">🚀 Продвинуть</a>
                    <a href="{{ route('listings.edit', $l) }}" class="btn btn-ghost btn-sm">Изменить</a>
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="archive({{ $l->id }})">В архив</button>
                @else
                    <button type="button" class="btn btn-primary btn-sm" wire:click="activate({{ $l->id }})">Восстановить</button>
                    <button type="button" class="btn btn-danger btn-sm" wire:click="delete({{ $l->id }})"
                            wire:confirm="Удалить объявление навсегда?">Удалить</button>
                @endif
            </div>
        </div>
    @empty
        <div class="empty">
            <div class="empty__icon">📭</div>
            {{ $tab === 'active' ? 'У вас пока нет активных объявлений.' : 'Архив пуст.' }}
        </div>
    @endforelse

    {{ $listings->links() }}

    @if ($payments->isNotEmpty())
        <div class="panel" style="margin-top: 30px">
            <h3>Платежи</h3>
            <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Услуга</th><th>Сумма</th><th>Статус</th><th>Дата</th></tr></thead>
                <tbody>
                @foreach ($payments as $p)
                    <tr wire:key="pay-{{ $p->id }}">
                        <td>{{ $p->id }}</td>
                        <td>{{ $p->packageConfig()['title'] ?? $p->package }} @if ($p->listing)<span class="muted">· {{ \Illuminate\Support\Str::limit($p->listing->title, 30) }}</span>@endif</td>
                        <td>{{ number_format($p->amount, 0, ',', ' ') }} ₽</td>
                        <td class="status status--{{ $p->status }}">{{ ['paid' => 'Оплачен', 'pending' => 'Ожидает', 'failed' => 'Отменён'][$p->status] ?? $p->status }}</td>
                        <td class="muted">{{ $p->created_at->format('d.m.Y H:i') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </div>
    @endif
</div>
