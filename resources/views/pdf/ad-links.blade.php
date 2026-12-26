<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><title>Рекламные ссылки</title>@include('pdf._style')</head>
<body>
<h1>Рекламные ссылки</h1>
<div class="muted">Период: {{ $periodLabel }} · {{ $campaignLabel }} · сформирован {{ now()->format('d.m.Y H:i') }}</div>

<table style="width:auto;margin:10px 0 14px">
    <tr><td>Ссылок</td><td class="right"><b>{{ $links->count() }}</b></td><td style="width:24px"></td>
        <td>Переходов</td><td class="right"><b>{{ $links->sum('clicks_count') }}</b></td><td style="width:24px"></td>
        <td>Уникальных</td><td class="right">{{ $links->sum('unique_count') }}</td><td style="width:24px"></td>
        <td>Визитов</td><td class="right">{{ $links->sum('visits_count') }}</td><td style="width:24px"></td>
        <td>Регистраций</td><td class="right"><b>{{ $links->sum('users_count') }}</b></td></tr>
</table>

<table>
    <thead><tr><th>Кампания</th><th>Название</th><th>Код</th><th>Создана</th><th>Статус</th><th class="right">Переходов</th><th class="right">Уникальных</th><th class="right">Визитов</th><th class="right">Регистраций</th><th class="right">Конверсия</th><th>Последний переход</th></tr></thead>
    <tbody>
    @forelse($links as $l)
        <tr>
            <td>{{ $l->campaign?->name ?? '—' }}</td>
            <td>{{ $l->name }}@if($l->note)<div class="muted">{{ $l->note }}</div>@endif</td>
            <td>{{ $l->code }}</td>
            <td>{{ $l->created_at->format('d.m.Y') }}</td>
            <td>{{ $l->is_active ? 'активна' : 'выключена '.($l->deactivated_at?->format('d.m.Y') ?? '') }}</td>
            <td class="right">{{ $l->clicks_count }}</td>
            <td class="right">{{ $l->unique_count }}</td>
            <td class="right">{{ $l->visits_count }}</td>
            <td class="right">{{ $l->users_count }}</td>
            <td class="right">{{ $l->unique_count ? number_format($l->users_count * 100 / $l->unique_count, 1, ',', '') .'%' : '—' }}</td>
            <td>{{ $l->clicks_max_clicked_at ? \Illuminate\Support\Carbon::parse($l->clicks_max_clicked_at)->format('d.m.Y H:i') : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="11" class="muted">Ссылок по выбранным фильтрам нет.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="muted">Переход — открытие ссылки; уникальный — первый переход с этого браузера. Визит — посещение сайта по ссылке. Регистрация — пользователь, зарегистрировавшийся в течение 30 дней после перехода. Конверсия — регистрации / уникальные переходы. В периоде показаны только ссылки, которые тогда работали.</p>
</body></html>
