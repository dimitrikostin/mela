{{-- Логотип компании, а если его нет, буква на цветном фоне. $company, необязательно $size = 'lg' --}}
@if($company->logoUrl())
    <img class="avatar avatar-logo {{ ($size ?? '') === 'lg' ? 'avatar-lg' : '' }}" src="{{ $company->logoUrl() }}" alt="{{ $company->name }}" loading="lazy">
@else
    <div class="avatar {{ ($size ?? '') === 'lg' ? 'avatar-lg' : '' }}" style="--h:{{ $company->hue() }}">{{ $company->initial() }}</div>
@endif
