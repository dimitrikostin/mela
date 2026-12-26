<x-layouts.app title="Отписка от рассылки">
    <div class="card" style="max-width:520px;margin:30px auto;text-align:center">
        @if($done)
            <h1>Вы отписались</h1>
            <p>Письма с предложениями на адрес <b>{{ $user->email }}</b> больше приходить не будут. Служебные письма (коды входа, платежи, сообщения) продолжат приходить.</p>
        @else
            <h1>Отписаться от рассылки?</h1>
            <p>Адрес: <b>{{ $user->email }}</b></p>
            <form method="POST" action="{{ route('mailing.unsubscribe', $token) }}">@csrf<button class="btn btn-primary" type="submit">Отписаться</button></form>
        @endif
    </div>
</x-layouts.app>
