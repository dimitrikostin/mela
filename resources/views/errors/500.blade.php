@php
    // Страница должна открываться, даже если сломалось что-то общее: ничего лишнего не подключаем
    $__report = request()->attributes->get('error_report');
    $__token = $__report?->public_token;
    $__id = $__report?->id;
@endphp
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Что-то пошло не так — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css').'?v='.(@filemtime(public_path('css/app.css')) ?: '') }}">
</head>
<body class="auth-page">
<div class="auth-top"><a class="brand" href="{{ url('/') }}">мена<span>.рф</span></a></div>
<div style="width:100%;max-width:520px">
    <div class="card">
        <h1>Что-то пошло не так</h1>
        <p class="muted">На сайте произошла ошибка. Мы уже получили о ней запись и разберёмся. Попробуйте обновить страницу или вернуться на главную.@if($__id) <br>Код обращения: <b>№{{ $__id }}</b>.@endif</p>
        <div class="actions" style="margin-bottom:6px">
            <a class="btn btn-primary" href="{{ url('/') }}">На главную</a>
            <a class="btn btn-ghost" href="javascript:location.reload()">Обновить страницу</a>
        </div>

        @if($__token)
            <hr style="margin:18px 0;border:0;border-top:1px solid var(--border)">
            <form method="POST" action="{{ route('error-report.store') }}">
                <input type="hidden" name="token" value="{{ $__token }}">
                <label for="er-comment" class="small"><b>Хотите помочь?</b> Расскажите, что вы делали, когда появилась ошибка (необязательно):</label>
                <textarea id="er-comment" name="comment" class="input" maxlength="1000" style="min-height:90px;margin:8px 0 12px" placeholder="Например: нажал «Выйти» на главной странице"></textarea>
                <button type="submit" class="btn btn-outline">Отправить разработчикам</button>
                <p class="muted small" style="margin:8px 0 0">Мы получим код ошибки и ваш комментарий. Личные данные в сообщение не добавляются.</p>
            </form>
        @endif
    </div>
</div>
</body>
</html>
