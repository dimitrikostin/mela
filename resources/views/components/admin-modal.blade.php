@props(['title' => '', 'users' => []])
@php
    // Ссылки на ленту действий пользователей из окна проверки (метка => id пользователя); только с правом на «Логи пользователей»
    $__logLinks = auth()->user()?->canAdmin('logs') ? collect($users)->filter()->unique() : collect();
@endphp
<div class="amodal" role="dialog" aria-modal="true" aria-label="{{ $title }}" wire:key="amodal" wire:click.self="closeRow" x-data x-on:keydown.escape.window="$wire.closeRow()">
    <div class="amodal-box">
        <div class="amodal-head">
            <h2>{{ $title }}</h2>
            <button type="button" class="amodal-x" wire:click="closeRow" aria-label="Закрыть">×</button>
        </div>
        @if($__logLinks->isNotEmpty())
            <div class="amodal-users small">
                <span class="muted">Все действия пользователя:</span>
                @foreach($__logLinks as $__label => $__uid)
                    <a href="{{ route('admin.logs.user', $__uid) }}" target="_blank" rel="noopener">{{ $__label }} ↗</a>
                @endforeach
            </div>
        @endif
        <div class="amodal-body">{{ $slot }}</div>
    </div>
</div>
