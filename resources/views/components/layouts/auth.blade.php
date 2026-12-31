@props(['title' => null])
<!doctype html>
@php
    $__c = request()->cookie('slj_theme'); $__t = $__c === null ? null : \App\Support\Themes::resolve((string) $__c);
@endphp
<html lang="ru"@if($__t) data-theme="{{ $__t['slug'] }}" data-mode="{{ $__t['mode'] }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/app.css').'?v='.(@filemtime(public_path('css/app.css')) ?: '') }}">
    <link rel="stylesheet" href="{{ asset('css/kv.css').'?v='.(@filemtime(public_path('css/kv.css')) ?: '') }}">
    @include('partials.theme-css')
    @include('partials.brand-font')
    @livewireStyles
</head>
<body class="auth-page">
<div class="auth-top">
    <a class="brand" href="{{ route('home') }}">@if($__logoH = \App\Support\Logo::url('header'))<img class="brand-logo" src="{{ $__logoH }}" alt="" style="height:{{ \App\Support\Logo::height('header') }}px">@endif мена<span>.рф</span></a>
    <div class="actions" style="gap:8px">@include('partials.theme-switcher')</div>
</div>

<main class="auth-main">
    <div style="width:100%;max-width:{{ request()->routeIs('register', 'register.*') ? '640px' : '460px' }}">
        @if(session('status'))<div class="alert alert-ok">{{ session('status') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        {{ $slot }}
    </div>
</main>

<div class="auth-foot"><a href="{{ route('home') }}">← На главную</a></div>

@include('partials.cookie-banner')
@livewireScripts
<script src="{{ asset('js/dropdown.js').'?v='.(@filemtime(public_path('js/dropdown.js')) ?: '') }}" defer></script>
@include('partials.theme-script')
</body>
</html>
