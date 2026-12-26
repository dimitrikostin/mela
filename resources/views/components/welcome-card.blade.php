@props(['title' => '', 'text' => '', 'image' => null, 'btnText' => '', 'btnUrl' => ''])
<div class="wp-card-body">
    @if($image)<img class="wp-img" src="{{ $image }}" alt="" loading="lazy">@endif
    @if($title !== '')<h2 class="wp-title">{{ $title }}</h2>@endif
    @if($text !== '')<div class="wp-text">{!! nl2br(e($text)) !!}</div>@endif
    @if($btnText !== '' && $btnUrl !== '')<a class="btn btn-primary wp-btn" href="{{ $btnUrl }}" data-wp-close>{{ $btnText }}</a>@endif
</div>
