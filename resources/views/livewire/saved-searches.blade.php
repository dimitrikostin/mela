<div class="narrow">
    <h1>Сохранённые поиски</h1>
    <p class="muted">Сохраняйте поиск в каталоге кнопкой «🔔 Сохранить поиск» — здесь будет видно, сколько появилось новых объявлений.</p>

    @forelse ($searches as $s)
        @php($new = $s->newCount())
        <div class="saved" wire:key="ss-{{ $s->id }}">
            <button type="button" class="saved__main" wire:click="open({{ $s->id }})">
                <b>{{ $s->name }}</b>
                <span class="muted small">Просмотрено {{ $s->last_seen_at->diffForHumans() }}</span>
            </button>
            @if ($new)
                <span class="badge badge--top">+{{ $new >= 99 ? '99' : $new }} новых</span>
            @endif
            <button type="button" class="btn btn-ghost btn-sm" wire:click="delete({{ $s->id }})" wire:confirm="Удалить сохранённый поиск?">✕</button>
        </div>
    @empty
        <div class="empty">
            <div class="empty__icon">🔔</div>
            Пока нет сохранённых поисков.
            <p><a href="{{ route('listings.index') }}" class="btn btn-primary btn-sm">Перейти в каталог</a></p>
        </div>
    @endforelse
</div>
