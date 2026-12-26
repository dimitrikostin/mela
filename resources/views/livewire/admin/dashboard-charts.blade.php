<div>
    <div class="between" style="margin:24px 0 12px;flex-wrap:wrap;gap:8px">
        <h2 style="margin:0">Динамика</h2>
        <div class="seg" role="group" aria-label="Период графиков">
            @foreach($ranges as $k => $r)
                <button type="button" class="btn btn-sm {{ $range === $k ? 'btn-primary' : 'btn-ghost' }}" wire:click="setRange('{{ $k }}')">{{ $r[2] }}</button>
            @endforeach
        </div>
    </div>
    <div class="grid grid-2" wire:loading.class="muted">
        @include('partials.line-chart', ['title' => 'Посетители', 'data' => $visitors, 'lines' => [
            'all' => ['Все', 'var(--chart1)'], 'registered' => ['Зарегистрированные', 'var(--chart2)'],
            'company' => ['Компании', 'var(--chart3)'], 'executor' => ['Исполнители', 'var(--c-srv)'], 'customer' => ['Заказчики', 'var(--c-req)']]])
        @include('partials.line-chart', ['title' => 'Активные вакансии', 'data' => $listings + ['kind' => 'level'], 'lines' => [
            'total' => ['Всего', 'var(--chart1)'], 'paid' => ['Платные', 'var(--chart2)'], 'promoted' => ['Продвинутые', 'var(--chart3)']]])
        @include('partials.line-chart', ['title' => 'Посетители на сайте', 'data' => $online + ['kind' => 'level'], 'lines' => [
            'online' => ['На сайте', 'var(--chart1)']]])
        @include('partials.line-chart', ['title' => 'Инциденты и жалобы', 'data' => $problems, 'lines' => [
            'total' => ['Вместе', 'var(--danger)'], 'complaints' => ['Жалобы', 'var(--chart3)'], 'incidents' => ['Инциденты ПДн', 'var(--chart1)']]])
    </div>
</div>
