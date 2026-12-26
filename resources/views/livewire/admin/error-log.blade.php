<div>
    @include('admin._nav', ['active' => 'errors'])
    <div class="between" style="margin-bottom:12px">
        <h1 style="margin:0">Ошибки сайта</h1>
        <button type="button" class="btn btn-ghost btn-sm" wire:click="clearResolved" data-confirm="Удалить все исправленные записи?">Очистить исправленные</button>
    </div>
    @include('partials.flash')
    <p class="muted small">Сюда попадают необработанные ошибки (код 500). Одинаковые ошибки объединяются, число повторений растёт. Посетитель может нажать на странице ошибки «Отправить разработчикам»: его сообщение появится здесь.</p>

    <div class="row" style="margin-bottom:18px">
        {{-- Каждый выпадающий список в своей обёртке: скрипт оформления (dropdown.js) вставляет рядом с ним свой элемент, и без обёртки Livewire пересоздаёт поле поиска, а фокус пропадает. --}}
        <span style="display:contents"><select class="input" wire:model.live="status">
            <option value="open">Требуют внимания</option>
            <option value="new">Только новые</option>
            <option value="resolved">Исправленные</option>
            <option value="all">Все</option>
        </select></span>
        <input class="input" type="search" placeholder="Текст ошибки, класс, файл или адрес" wire:key="search-error-log" wire:model.live.debounce.400ms="search">
    </div>

    @forelse($reports as $r)
        <div class="card" wire:key="er{{ $r->id }}">
            <div class="between" style="align-items:flex-start;gap:12px">
                <div style="min-width:0">
                    <h3 style="margin:0 0 4px;word-break:break-word">{{ $r->shortClass() }}</h3>
                    <div class="small" style="word-break:break-word">{{ \Illuminate\Support\Str::limit((string) $r->message, 220) }}</div>
                    <div class="muted small" style="margin-top:4px">{{ $r->file }}:{{ $r->line }}</div>
                </div>
                <span class="badge {{ ['new' => 'badge-danger', 'seen' => 'badge-warn', 'resolved' => 'badge-ok'][$r->status] ?? 'badge-muted' }}">{{ \App\Models\ErrorReport::STATUSES[$r->status] ?? $r->status }}</span>
            </div>
            <p class="small muted" style="margin:10px 0 0">
                Повторений: <b>{{ $r->occurrences }}</b> · первая {{ $r->first_seen_at->format('d.m.Y H:i') }} · последняя {{ $r->last_seen_at->format('d.m.Y H:i') }}
                @if($r->user_reports) · <span class="badge badge-warn">сообщений от посетителей: {{ $r->user_reports }}</span>@endif
            </p>

            @if($openId === $r->id)
                <dl class="kv" style="margin-top:14px">
                    <dt>Класс</dt><dd style="word-break:break-all">{{ $r->exception }}</dd>
                    <dt>Сообщение</dt><dd style="white-space:pre-line;word-break:break-word">{{ $r->message }}</dd>
                    <dt>Где</dt><dd>{{ $r->file }}:{{ $r->line }}</dd>
                    <dt>Запрос</dt><dd>{{ $r->method }} {{ $r->path }}</dd>
                    <dt>Пользователь</dt><dd>{{ $r->user ? $r->user->name.' · '.$r->user->email : 'не вошёл в аккаунт (или неизвестен)' }}</dd>
                </dl>
                @if($r->user_comments)
                    <h4 style="margin:14px 0 6px">Сообщения посетителей</h4>
                    @foreach(array_reverse((array) $r->user_comments) as $c)
                        <div class="alert alert-info small" style="white-space:pre-line">{{ $c['at'] ?? '' }}@if(! empty($c['user_id'])) · пользователь №{{ $c['user_id'] }}@endif: {{ $c['text'] ?? '' }}</div>
                    @endforeach
                @endif
                <h4 style="margin:14px 0 6px">Трассировка</h4>
                <pre style="max-height:360px;overflow:auto;font-size:12px;line-height:1.45;padding:12px;border:1px solid var(--border);border-radius:8px;background:var(--surface2);white-space:pre-wrap;word-break:break-all">{{ $r->trace }}</pre>
            @endif

            <div class="actions" style="margin-top:12px">
                <button type="button" class="btn btn-outline btn-sm" wire:click="toggle('{{ $r->id }}')">{{ $openId === $r->id ? 'Свернуть' : 'Подробнее и лог' }}</button>
                @if($r->status === 'resolved')
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="reopen('{{ $r->id }}')">Вернуть в новые</button>
                @else
                    <button type="button" class="btn btn-primary btn-sm" wire:click="resolve('{{ $r->id }}')">Исправлена</button>
                @endif
                <button type="button" class="btn btn-ghost btn-sm" wire:click="delete('{{ $r->id }}')" data-confirm="Удалить запись?">Удалить</button>
            </div>
        </div>
    @empty
        <div class="card" style="text-align:center"><p class="muted">Ошибок нет. Это хорошо.</p></div>
    @endforelse

    {{ $reports->links() }}
</div>
