<x-layouts.app title="Рассылка">
    @if(! auth()->user()->isAdmin())@include('me._nav', ['active' => 'mailing'])@endif
    <h1>Рассылка</h1>
    @if(session('status'))<div class="alert alert-ok">{{ session('status') }}</div>@endif
    <div class="card" style="max-width:620px">
        <form method="POST" action="{{ route('mailing.update') }}">
            @csrf
            <label class="check"><input type="checkbox" name="mailing" value="1" @checked($wants)> <span>Присылать на почту предложения платформы: скидки, новости. @include('partials.doc', ['key' => 'mailing', 'text' => 'Согласие'])</span></label>
            @if($wants && $since)<p class="muted small">Согласие дано {{ $since->format('d.m.Y') }}.</p>@endif
            <button class="btn btn-primary" type="submit">Сохранить</button>
        </form>
        <p class="muted small" style="margin-top:14px">Служебные письма (код входа, платежи, сообщения, модерация) приходят независимо от этой настройки.</p>
    </div>
</x-layouts.app>
