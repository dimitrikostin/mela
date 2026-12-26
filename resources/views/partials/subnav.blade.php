{{-- Меню раздела. Если не помещается в одну строку, превращается в бургер (см. partials/subnav-script). --}}
@php
    $compact = $compact ?? false;
    $current = collect($links)->firstWhere('key', $active);
    $badgeTotal = collect($links)->sum(fn ($l) => (int) ($l['badge'] ?? 0));
    $navId = 'subnav-'.substr(md5(json_encode(array_column($links, 'key'))), 0, 6);
@endphp
<div class="subnav-wrap adm-nav" data-subnav data-scope="{{ $scope ?? '' }}" wire:ignore>
    <button type="button" class="subnav-toggle" aria-expanded="false" aria-controls="{{ $navId }}">
        <span class="burger" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="subnav-cur">{{ $current['label'] ?? 'Меню' }}</span>
        @if($badgeTotal)<span class="nbadge" data-total>{{ $badgeTotal }}</span>@endif
    </button>
    <nav class="subnav {{ $compact ? 'compact' : '' }}" id="{{ $navId }}">
        @foreach($links as $l)
            @if(! empty($l['group']))<span class="subnav-group">{{ $l['group'] }}</span>@endif
            <a href="{{ $l['url'] }}" data-key="{{ $l['key'] }}" class="{{ $active === $l['key'] ? 'on' : '' }}">{{ $l['label'] }}@if(! empty($l['badge'])) <span class="nbadge">{{ $l['badge'] }}</span>@endif</a>
        @endforeach
    </nav>
</div>
