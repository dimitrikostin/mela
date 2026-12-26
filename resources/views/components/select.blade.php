@props(['req' => false, 'label', 'name'])
<div class="field">
    <label for="{{ $name }}">{{ $label }}@if($req)<span class="req" aria-hidden="true"> *</span>@endif</label>
    <select id="{{ $name }}" @if($req) aria-required="true" @endif {{ $attributes->merge(['class' => 'input']) }}>{{ $slot }}</select>
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
