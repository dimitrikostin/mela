@props(['req' => false, 'label', 'name', 'hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}@if($req)<span class="req" aria-hidden="true"> *</span>@endif</label>
    <textarea id="{{ $name }}" @if($req) aria-required="true" @endif {{ $attributes->merge(['class' => 'input']) }}></textarea>
    @if($hint)<small class="muted">{{ $hint }}</small>@endif
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
