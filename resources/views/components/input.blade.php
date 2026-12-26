@props(['req' => false, 'label', 'name', 'type' => 'text', 'hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}@if($req)<span class="req" aria-hidden="true"> *</span>@endif</label>
    @if($type === 'password')
        {{-- Пароль с «глазиком»: показать или скрыть набранное.
             wire:ignore.self — Livewire после проверки поля (по blur) не возвращает type="password" и не прячет показанный пароль --}}
        <div class="pw-wrap">
            <input id="{{ $name }}" type="password" wire:ignore.self @if($req) aria-required="true" @endif {{ $attributes->merge(['class' => 'input pw-input']) }}>
            <x-pw-eye :for="$name" />
        </div>
    @else
        <input id="{{ $name }}" type="{{ $type }}" @if($req) aria-required="true" @endif {{ $attributes->merge(['class' => 'input']) }}>
    @endif
    @if($hint)<small class="muted">{{ $hint }}</small>@endif
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
