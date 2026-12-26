<div>
    @include('me._nav', ['active' => 'notifications'])
    <h1>Уведомления</h1>
    <p class="muted">Важные события: новые и выполненные заказы, напоминания, отзывы. Те же сообщения приходят на почту.</p>

    @forelse($items as $n)
        <div class="card" style="padding:18px 22px;{{ in_array($n->id, $unreadIds, true) ? 'border-left:4px solid var(--primary)' : '' }}" wire:key="n{{ $n->id }}">
            <div class="between">
                <b>{{ $n->title }}</b>
                <span class="muted small">{{ $n->created_at->format('d.m.Y H:i') }}</span>
            </div>
            <p style="margin:6px 0 10px">{{ $n->body }}</p>
            @if($n->url)<a class="btn btn-outline btn-sm" href="{{ $n->url }}">Открыть</a>@endif
        </div>
    @empty
        <div class="card" style="text-align:center"><p class="muted" style="margin:0">Пока уведомлений нет.</p></div>
    @endforelse
</div>
