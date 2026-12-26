@props(['label', 'name', 'hint' => null, 'placeholder' => 'Выберите город'])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <select id="{{ $name }}" {{ $attributes->merge(['class' => 'input']) }}>
        <option value="">{{ $placeholder }}</option>
        @foreach(\App\Support\Geo::tree() as $__region)
            <optgroup label="{{ $__region->name }}">
                @foreach($__region->cities as $__city)
                    <option value="{{ $__city->id }}">{{ $__city->name }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    @if($hint)<p class="small muted">{{ $hint }}</p>@endif
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
