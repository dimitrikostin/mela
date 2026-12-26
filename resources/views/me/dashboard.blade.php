<x-layouts.app title="Кабинет">
    @include('me._nav', ['active' => 'dashboard'])

    <h1>Кабинет</h1>
    @if(! $user->hasVerifiedEmail())
        <div class="alert alert-warn">Подтвердите email: мы отправили ссылку на {{ $user->email }}. Без этого объявление нельзя отправить на проверку.</div>
    @endif

    <div class="grid grid-2" style="margin-top:18px">
        <div class="card">
            <h3>Мои объявления</h3>
            <p class="muted small">Подача объявлений из кабинета появится в ближайшем обновлении. Два объявления в месяц — бесплатно, дальше 190 ₽ за объявление.</p>
            <a class="btn btn-ghost" href="{{ route('tariffs') }}">Тарифы</a>
        </div>
        <div class="card">
            <h3>Сообщения</h3>
            <p class="muted small">Переписка с продавцами и покупателями — в чате на сайте. Телефон не публикуется.</p>
            <a class="btn btn-ghost" href="{{ route('me.chats') }}">Открыть сообщения</a>
        </div>
    </div>
</x-layouts.app>
