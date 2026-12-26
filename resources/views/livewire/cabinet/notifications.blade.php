<div wire:poll.30s="pollTick">
    @include('cabinet._nav', ['active' => 'notifications'])
    <div class="between" style="margin-bottom:20px">
        <h1 style="margin:0">Уведомления</h1>
        @if($unread)<button type="button" class="btn btn-ghost btn-sm" wire:click="markAllRead">Отметить все прочитанными</button>@endif
    </div>

    @forelse($items as $n)
        <div class="notif notif-{{ $n->type }} {{ $n->read_at ? '' : 'unread' }}" wire:key="n{{ $n->id }}">
            <div class="notif-ico">{{ ['success' => '✓', 'warning' => '!', 'danger' => '✕', 'info' => 'i'][$n->type] ?? 'i' }}</div>
            <div class="notif-main">
                <div class="between" style="gap:8px">
                    <b>{{ $n->title }}</b>
                    <span class="muted small">{{ $n->created_at->format('d.m.Y H:i') }}</span>
                </div>
                @if($n->body)<p style="margin:6px 0 12px">{{ $n->body }}</p>@endif
                <div class="actions">
                    @if($n->url)<button type="button" class="btn btn-ghost btn-sm" wire:click="open('{{ $n->id }}')">Перейти</button>@endif
                    @if(! $n->read_at)<button type="button" class="btn btn-ghost btn-sm" wire:click="markRead('{{ $n->id }}')">Отметить прочитанным</button>@endif
                </div>
            </div>
        </div>
    @empty
        <div class="card" style="text-align:center;padding:48px 32px">
            <h3>Пока нет уведомлений</h3>
            <p class="muted" style="margin:0">Здесь появятся решения модерации, окончание сроков вакансий, ответы поддержки и другие события.</p>
        </div>
    @endforelse

    {{ $items->links() }}
</div>
