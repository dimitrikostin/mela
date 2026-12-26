<div>
    @include('admin._nav', ['active' => 'subscribers'])
    <h1>Подписчики рассылки</h1>
    <p class="muted">Только те, кто сам отметил согласие при регистрации или в кабинете. Рекламные письма отправляйте только на подтверждённые адреса и всегда со ссылкой «Отписаться».</p>

    <div class="grid grid-3" style="margin-bottom:16px">
        <div class="card stat"><b>{{ $activeCount }}</b><span>согласий действует (из {{ $totalUsers }} пользователей)</span></div>
        <div class="card stat"><b>{{ $verifiedCount }}</b><span>из них с подтверждённой почтой</span></div>
        <div class="card stat"><b>{{ $revokedCount }}</b><span>отписались</span></div>
    </div>

    <div class="card" style="margin-bottom:12px">
        <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
            <div class="field" style="margin:0"><label for="s">Поиск</label><input id="s" class="input" type="search" wire:key="search-subscribers" wire:model.live.debounce.400ms="search" placeholder="Почта или имя"></div>
            <div class="field" style="margin:0"><label for="r">Тип</label><select id="r" class="input" wire:model.live="role"><option value="">Все</option><option value="company">Компании</option><option value="executor">Исполнители</option><option value="customer">Заказчики</option></select></div>
            <div class="field" style="margin:0"><label for="w">Показать</label><select id="w" class="input" wire:model.live="show"><option value="active">Действующие согласия</option><option value="verified">Только с подтверждённой почтой</option><option value="revoked">Отписавшиеся</option></select></div>
            <a class="btn btn-outline" href="{{ route('admin.subscribers.csv', ['show' => $show, 'role' => $role, 'search' => $search]) }}">Скачать CSV</a>
        </div>
    </div>

    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th>Почта</th><th>Имя</th><th>Тип</th><th>Почта подтверждена</th><th>Согласие</th><th>Отписка</th></tr></thead>
            <tbody>
            @forelse($rows as $u)
                <tr wire:key="s{{ $u->id }}">
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->name }}</td>
                    <td>{{ ['company' => 'Компания', 'executor' => 'Исполнитель', 'customer' => 'Заказчик'][$u->role] ?? $u->role }}</td>
                    <td>{{ $u->email_verified_at ? 'да' : 'нет' }}</td>
                    <td>{{ $u->mailing_consent_at->format('d.m.Y H:i') }}</td>
                    <td>{{ $u->mailing_revoked_at?->format('d.m.Y H:i') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Пока никого нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px">{{ $rows->links() }}</div>
</div>
