<div wire:poll.30s>
    @include('admin._nav', ['active' => 'notifications'])
    <div class="between" style="margin-bottom:20px">
        <h1 style="margin:0">Уведомления</h1>
        @if($unread)<button type="button" class="btn btn-ghost btn-sm" wire:click="markAllRead">Отметить все прочитанными</button>@endif
    </div>
    <p class="muted small" style="margin-top:-8px">Регистрации, изменения компаний, новые вакансии на модерации, оплаты. Лента общая для всех администраторов.</p>
    <div class="row" style="gap:8px;margin-bottom:12px">
        <input class="input" type="search" style="max-width:420px" placeholder="Поиск: название вакансии, компания, «возврат»…" aria-label="Поиск по уведомлениям" wire:key="search-notifications" wire:model.live.debounce.400ms="q" maxlength="100">
        @if($searching)<button type="button" class="btn btn-ghost btn-sm" wire:click="clearSearch">Сбросить</button>@endif
    </div>
    <div class="row" style="gap:8px;margin-bottom:12px;flex-wrap:wrap">
        <button type="button" class="btn btn-sm btn-outline" wire:click="toggleAll">{{ count($sel) === count($cats) ? 'Выключить все' : 'Включить все' }}</button>
        @foreach($cats as $key => [$label, $color])
            <label class="ul-chip {{ in_array($key, $sel, true) ? 'on' : '' }}" style="--c:{{ $color }}" wire:key="nc{{ $key }}">
                <input type="checkbox" @checked(in_array($key, $sel, true)) wire:click="toggle('{{ $key }}')">
                <i></i>{{ $label }}
            </label>
        @endforeach
    </div>

    @forelse($items as $n)
        <div class="notif notif-{{ $n->type }} {{ $n->read_at ? '' : 'unread' }}" wire:key="an{{ $n->id }}">
            <div class="notif-ico">{{ ['success' => '✓', 'warning' => '!', 'danger' => '✕', 'info' => 'i'][$n->type] ?? 'i' }}</div>
            <div class="notif-main">
                <div class="between" style="gap:8px">
                    <b>{{ $n->title }}</b>
                    <span class="muted small">{{ $n->created_at->format('d.m.Y H:i') }}</span>
                </div>
                @if($n->body)<p class="notif-body">{{ $n->body }}</p>@endif
                <div class="actions">
                    @if($n->url)<button type="button" class="btn btn-ghost btn-sm" wire:click="open('{{ $n->id }}')">Перейти</button>@endif
                    @if(! $n->read_at)<button type="button" class="btn btn-ghost btn-sm" wire:click="markRead('{{ $n->id }}')">Отметить прочитанным</button>@endif
                </div>
            </div>
        </div>
    @empty
        <div class="card" style="text-align:center;padding:48px 32px">
            <h3>{{ count($sel) ? ($searching ? 'Ничего не найдено' : 'Нет уведомлений') : 'Все фильтры выключены' }}</h3>
            <p class="muted" style="margin:0">{{ count($sel) ? ($searching ? 'Попробуйте другое слово или сбросьте поиск.' : 'Здесь появятся важные события платформы.') : 'Отметьте нужные виды или нажмите «Включить все».' }}</p>
        </div>
    @endforelse

    {{ $items->links() }}
</div>
