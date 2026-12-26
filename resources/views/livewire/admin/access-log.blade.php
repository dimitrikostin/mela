<div>
    @include('admin._nav', ['active' => 'access-log'])
    <h1>Журнал доступа</h1>
    <p class="muted small">Входы и выходы, коды из писем, просмотр переписки, выгрузки, удаление данных и открытые разделы админки. Записи хранятся 12 месяцев.</p>

    <div class="card" style="margin-bottom:18px">
        <div class="row" style="align-items:flex-end">
            <div class="field">
                <label for="period">Период</label>
                <select id="period" class="input" wire:model.live="period">
                    @foreach(\App\Support\Journals::PERIODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            @if($period === 'custom')
                <div class="field"><label for="from">С</label><input id="from" type="date" class="input" wire:model.live="from"></div>
                <div class="field"><label for="to">По</label><input id="to" type="date" class="input" wire:model.live="to"></div>
            @endif
            <div class="field">
                <label for="event">Событие</label>
                <select id="event" class="input" wire:model.live="event">
                    <option value="">Все</option>
                    @foreach($events as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="search">Поиск по почте, имени, IP или тексту</label>
                <input id="search" class="input" wire:key="search-access-log" wire:model.live.debounce.400ms="search">
            </div>
            @if(! $error)<div class="field"><a class="btn btn-outline btn-sm" href="{{ route('admin.journals.pdf', ['journal' => 'access'] + $pdfQuery) }}">Скачать PDF</a></div>@endif
        </div>
        @if($error)<p class="err" style="margin-top:8px">{{ $error }}</p>@endif
    </div>

    <div class="card" style="overflow-x:auto">
        <table class="table">
            <thead><tr><th>Время</th><th>Событие</th><th>Пользователь</th><th>Объект</th><th>IP</th><th>Подробности</th></tr></thead>
            <tbody>
            @forelse($logs as $l)
                <tr>
                    <td class="small">{{ $l->created_at?->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $events[$l->event] ?? $l->event }}</td>
                    <td class="small">{{ $l->user?->email ?? '—' }}</td>
                    <td class="small">{{ $l->subject_type ? $l->subject_type.' #'.$l->subject_id : '—' }}</td>
                    <td class="small">{{ $l->ip }}</td>
                    <td class="small muted">@if($l->details){{ \Illuminate\Support\Str::limit(json_encode($l->details, JSON_UNESCAPED_UNICODE), 120) }}@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Записей нет.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $logs->links() }}
    </div>
</div>
