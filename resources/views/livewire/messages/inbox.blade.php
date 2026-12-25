<div class="inbox {{ $current ? 'has-active' : '' }}">
    <aside class="inbox__list">
        <h1 class="inbox__heading">Сообщения</h1>

        @forelse ($conversations as $c)
            @php($other = $c->buyer_id === $me ? $c->seller : $c->buyer)
            <button type="button" wire:key="conv-{{ $c->id }}" wire:click="open({{ $c->id }})"
                    class="conv {{ $current?->id === $c->id ? 'is-active' : '' }}">
                <span class="conv__img" style="background: {{ $c->listing?->cover?->color ?? 'var(--surface-2)' }}">
                    @if ($c->listing?->cover)
                        <img src="{{ $c->listing->cover->url('sm') }}" alt="" loading="lazy" width="52" height="52">
                    @endif
                </span>
                <span class="conv__text">
                    <b>{{ $other?->name }}</b>
                    <span class="muted small ellipsis">{{ $c->listing?->title }}</span>
                    <span class="small ellipsis">{{ $c->lastMessage ? ($c->lastMessage->user_id === $me ? 'Вы: ' : '').$c->lastMessage->body : 'Нет сообщений' }}</span>
                </span>
                @if ($c->unread_count)
                    <b class="dot dot--inline">{{ $c->unread_count }}</b>
                @endif
            </button>
        @empty
            <div class="empty">
                <div class="empty__icon">💬</div>
                Здесь появятся переписки с продавцами и покупателями.
            </div>
        @endforelse
    </aside>

    <section class="inbox__chat">
        @if ($current)
            @php($other = $current->buyer_id === $me ? $current->seller : $current->buyer)
            <header class="chat__head">
                <button type="button" class="link-btn only-mobile" wire:click="back">‹</button>
                <div>
                    <b>{{ $other?->name }}</b>
                    @if ($current->listing)
                        <a href="{{ $current->listing->url() }}" class="muted small" style="display: block">
                            {{ $current->listing->title }} · {{ $current->listing->priceLabel() }}
                        </a>
                    @endif
                </div>
            </header>

            {{-- Опрос раз в 10 сек и только пока вкладка видима --}}
            <div class="chat__messages" wire:poll.10s.visible
                 x-data x-init="$el.scrollTop = $el.scrollHeight"
                 @message-sent.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)">
                @forelse ($messages as $m)
                    <div wire:key="m-{{ $m->id }}" class="msg {{ $m->user_id === $me ? 'msg--mine' : '' }}">
                        <div class="msg__bubble">{{ $m->body }}</div>
                        <time class="msg__time">{{ $m->created_at->format('d.m H:i') }}@if ($m->user_id === $me && $m->read_at) · ✓✓@endif</time>
                    </div>
                @empty
                    <p class="muted" style="text-align: center; margin-top: 40px">Начните разговор — спросите о товаре или договоритесь о встрече.</p>
                @endforelse
            </div>

            <form wire:submit="send" class="chat__form">
                <textarea class="textarea" rows="1" wire:model="body" placeholder="Сообщение…" maxlength="2000"
                          @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.send() }"></textarea>
                <button class="btn btn-primary" wire:loading.attr="disabled" wire:target="send">➤</button>
            </form>
            @error('body') <div class="error" style="padding: 0 14px 10px">{{ $message }}</div> @enderror
        @else
            <div class="empty only-desktop">
                <div class="empty__icon">👈</div>
                Выберите диалог
            </div>
        @endif
    </section>
</div>
