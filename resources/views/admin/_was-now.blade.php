{{-- «Было / стало» при повторной модерации. $prev — снимок до правки, $now — текущие значения (метка => текст) --}}
@php($__changed = collect($now)->filter(fn ($v, $k) => (string) ($prev[$k] ?? '') !== (string) $v))
@if($__changed->isNotEmpty())
    <div class="df-card" style="margin:14px 0;padding:14px 16px;border:1px solid var(--border);border-radius:5px">
        <h4 style="margin:0 0 4px">Что изменилось с прошлой проверки</h4>
        <p class="muted small" style="margin:0 0 6px">Слева было, справа стало. Отличия подсвечены.</p>
        @foreach($__changed as $__label => $__after)
            @php($__d = \App\Support\TextDiff::sides((string) ($prev[$__label] ?? ''), (string) $__after))
            <div class="df-field">
                <div class="df-label">{{ $__label }}</div>
                <div class="df-cols">
                    <div class="df-col df-old"><span class="df-tag">Было</span>@if(trim((string) ($prev[$__label] ?? '')) === '')<span class="muted">— пусто —</span>@else{!! $__d[0] !!}@endif</div>
                    <div class="df-col df-new"><span class="df-tag">Стало</span>@if(trim((string) $__after) === '')<span class="muted">— пусто —</span>@else{!! $__d[1] !!}@endif</div>
                </div>
            </div>
        @endforeach
    </div>
@endif
