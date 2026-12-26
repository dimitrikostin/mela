<div class="card" style="margin-bottom:18px" wire:poll.30s>
    <h2 style="margin-top:0">Сейчас на сайте</h2>
    <div class="row" style="gap:28px;flex-wrap:wrap">
        <div><div class="muted small">Посетителей за {{ $minutes }} минут</div><div style="font-size:1.8rem;font-weight:700">{{ $online }}</div></div>
        <div><div class="muted small">Из них вошли в аккаунт</div><div style="font-size:1.8rem;font-weight:700">{{ $onlineAuth }}</div></div>
        <div><div class="muted small">Без входа</div><div style="font-size:1.8rem;font-weight:700">{{ $onlineGuests }}</div></div>
        <div><div class="muted small">Зарегистрировано всего</div><div style="font-size:1.8rem;font-weight:700">{{ $users }}</div><div class="muted small">за 7 дней: +{{ $usersWeek }}</div></div>
        <div><div class="muted small">Компаний</div><div style="font-size:1.8rem;font-weight:700">{{ $companies }}</div></div>
        <div><div class="muted small">Исполнителей</div><div style="font-size:1.8rem;font-weight:700">{{ $executors }}</div></div>
    </div>
    <p class="muted small" style="margin:12px 0 0">Считаются визиты без администраторов и поисковых роботов. Вошедшим считается посетитель, который успел открыть страницу после входа.</p>
</div>
