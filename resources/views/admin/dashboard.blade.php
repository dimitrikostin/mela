<x-layouts.app title="Админка">
    @include('admin._nav', ['active' => 'dashboard'])
    <h1>Панель администратора</h1>
    @if(in_array(config('mail.default'), ['log', 'array'], true))
        <div class="alert alert-warn small">Почта не подключена: письма (подтверждение email, уведомления) не уходят пользователям, а только пишутся в журнал. Настройка — в <code>.env</code> (<code>MAIL_MAILER=smtp</code>), проверка командой <code>php artisan mail:test адрес</code>.</div>
    @endif
    @php
        $fin = auth()->user()->canAdmin('finance');
        $n = fn ($v) => number_format((int) $v, 0, ',', ' ');
        $tiles = [
            ['Требуют внимания', [
                [$pendingCompanies, 'компаний на проверке', route('admin.companies', ['status' => 'pending']), $pendingCompanies > 0],
                [$pendingVacancies, 'вакансий на модерации', \App\Support\LegacyRoute::url('admin.vacancies', ['status' => 'pending']), $pendingVacancies > 0],
                [$executorsPending, 'исполнителей на проверке', \App\Support\LegacyRoute::url('admin.executors', ['status' => 'pending']), $executorsPending > 0],
                [$servicesPending, 'услуг на модерации', \App\Support\LegacyRoute::url('admin.services'), $servicesPending > 0],
                [$profileChanges, 'правок профилей', route('admin.profile-changes'), $profileChanges > 0],
                [$supportUnread, 'чатов поддержки с новым', route('admin.support'), $supportUnread > 0],
                [$complaintsOpen, 'жалоб без решения', route('admin.complaints'), $complaintsOpen > 0],
            ]],
            ['Работодатели', [
                [$totalCompanies, 'компаний всего', route('admin.companies', ['status' => 'all']), false],
                [$publishedVacancies, 'вакансий опубликовано', null, false],
                [$trashed, 'вакансий в корзине', route('admin.trash'), false],
            ]],
            ['Заказчики и исполнители', [
                [$customers, 'заказчиков (+'.$customersMonth.' за месяц)', null, false],
                [$executors, 'одобренных исполнителей (+'.$executorsMonth.' новых профилей за месяц)', \App\Support\LegacyRoute::url('admin.executors'), false],
                [$servicesPublished, 'услуг опубликовано', \App\Support\LegacyRoute::url('admin.services'), false],
                [$requestsOpen, 'заявок на доске', \App\Support\LegacyRoute::url('admin.requests'), false],
                [$ordersActive, 'заказов в работе', null, false],
            ]],
        ];
    @endphp
    <div class="dash-compact">
        @foreach($tiles as [$title, $items])
            <div class="card dash-box">
                <h4>{{ $title }}</h4>
                @foreach($items as [$v, $label, $url, $hot])
                    @if($url)<a class="dash-row{{ $hot ? ' hot' : '' }}" href="{{ $url }}"><b>{{ $n($v) }}</b><span>{{ $label }}</span></a>
                    @else<div class="dash-row"><b>{{ $n($v) }}</b><span>{{ $label }}</span></div>@endif
                @endforeach
            </div>
        @endforeach
        @if($fin)
            <a class="card dash-box dash-money" href="{{ route('admin.finance') }}">
                <h4>Финансы</h4>
                <div class="dash-row"><b>{{ \App\Support\Money::format($revenue['net_income']) }}</b><span>чистый доход всего</span></div>
                <div class="dash-row"><b>{{ \App\Support\Money::format($revenueMonth['net_income']) }}</b><span>чистый доход за месяц</span></div>
                <div class="dash-row"><b>{{ \App\Support\Money::format($revenueMonth['tax']) }}</b><span>налог с покупок за месяц</span></div>
                <div class="dash-row"><b>{{ \App\Support\Money::format($revenue['pending']) }}</b><span>в ожидании</span></div>
            </a>
        @endif
    </div>
    @if(auth()->user()->canAdmin('analytics'))
        <livewire:admin.dashboard-charts />
    @endif
</x-layouts.app>
