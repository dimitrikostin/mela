<div>
    @include('admin._nav', ['active' => 'journals'])
    <div class="between" style="margin-bottom:12px">
        <h1 style="margin:0">Журналы по защите персональных данных</h1>
        <a class="btn btn-outline btn-sm" href="{{ route('admin.access-log') }}">Журнал доступа</a>
    </div>
    @include('partials.flash')
    <p class="muted small">Электронные журналы из организационных документов. Каждый можно выгрузить в PDF за неделю, месяц или любой период. Журнал доступа ведётся автоматически: его выгрузка есть на странице «Журнал доступа».</p>

    <div class="alert {{ $reviewOverdue ? 'alert-warn' : 'alert-info' }}" style="margin-bottom:14px">
        @if($lastReview)Журнал доступа просматривали {{ $lastReview->format('d.m.Y') }} ({{ $lastReview->diffForHumans() }}).@else Просмотров журнала доступа ещё не было.@endif
        @if($reviewOverdue) По приказу просмотр нужен раз в неделю: добавьте запись во вкладке «Просмотр журнала доступа».@endif
    </div>

    <div class="chips" style="margin-bottom:14px">
        @foreach(\App\Support\Journals::TABS as $key => $label)
            <button type="button" class="chip {{ $tab === $key ? 'on' : '' }}" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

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
            <div class="field" style="display:flex;gap:8px">
                <button type="button" class="btn btn-primary btn-sm" wire:click="newEntry">Добавить запись</button>
                @if(! $error)<a class="btn btn-outline btn-sm" href="{{ route('admin.journals.pdf', ['journal' => $tab] + $pdfQuery) }}">Скачать PDF</a>@endif
            </div>
        </div>
        @if($error)<p class="err" style="margin-top:8px">{{ $error }}</p>@endif
    </div>

    @if($formOpen)
        <div class="card" style="margin-bottom:18px">
            <h2 style="margin-top:0">{{ $editingId ? 'Изменить запись' : 'Новая запись' }}</h2>

            @if($tab === 'requests')
                <div class="row">
                    <div class="field"><label for="f-received">Получено</label><input id="f-received" type="datetime-local" class="input" wire:model="f.received_at">@error('f.received_at')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="field"><label for="f-subject">Кто обратился (имя или e-mail)</label><input id="f-subject" class="input" wire:model="f.subject">@error('f.subject')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
                <div class="row">
                    <div class="field"><label for="f-channel">Канал</label><select id="f-channel" class="input" wire:model="f.channel">@foreach(\App\Support\Journals::CHANNELS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="field"><label for="f-kind">Вид обращения</label><select id="f-kind" class="input" wire:model="f.kind">@foreach(\App\Support\Journals::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                </div>
                <div class="field"><label for="f-content">Содержание</label><textarea id="f-content" class="input" rows="3" wire:model="f.content"></textarea></div>
                <div class="row">
                    <div class="field"><label for="f-deadline">Срок ответа</label><input id="f-deadline" type="date" class="input" wire:model="f.deadline_at"><p class="muted small">Пусто — поставим 10 рабочих дней от даты получения.</p></div>
                    <div class="field"><label for="f-answered">Дата ответа</label><input id="f-answered" type="datetime-local" class="input" wire:model="f.answered_at"></div>
                </div>
                <div class="field"><label for="f-result">Результат</label><textarea id="f-result" class="input" rows="2" wire:model="f.result"></textarea></div>

            @elseif($tab === 'incidents')
                <div class="row">
                    <div class="field"><label for="f-detected">Выявлен</label><input id="f-detected" type="datetime-local" class="input" wire:model="f.detected_at">@error('f.detected_at')<p class="err">{{ $message }}</p>@enderror<p class="muted small">Уведомить Роскомнадзор нужно в течение 24 часов, прислать итоги расследования в течение 72 часов.</p></div>
                    <div class="field"><label for="f-status">Статус</label><select id="f-status" class="input" wire:model="f.status"><option value="open">Открыт</option><option value="closed">Закрыт</option></select></div>
                </div>
                <div class="field"><label for="f-desc">Что произошло</label><textarea id="f-desc" class="input" rows="3" wire:model="f.description"></textarea>@error('f.description')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="row">
                    <div class="field"><label for="f-scope">Какие данные и сколько субъектов</label><input id="f-scope" class="input" wire:model="f.data_scope"></div>
                    <div class="field"><label for="f-cause">Причина</label><input id="f-cause" class="input" wire:model="f.cause"></div>
                </div>
                <div class="row">
                    <div class="field"><label for="f-rkn1">Уведомление РКН отправлено (24 ч)</label><input id="f-rkn1" type="datetime-local" class="input" wire:model="f.rkn_notified_at"></div>
                    <div class="field"><label for="f-rkn2">Итоги расследования отправлены (72 ч)</label><input id="f-rkn2" type="datetime-local" class="input" wire:model="f.rkn_result_at"></div>
                </div>
                <div class="field"><label for="f-measures">Принятые меры</label><textarea id="f-measures" class="input" rows="2" wire:model="f.measures"></textarea></div>

            @else
                <div class="row">
                    <div class="field"><label for="f-reviewed">Дата просмотра</label><input id="f-reviewed" type="datetime-local" class="input" wire:model="f.reviewed_at"></div>
                    <div class="field"><label for="f-pf">Период журнала: с</label><input id="f-pf" type="date" class="input" wire:model="f.period_from">@error('f.period_from')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="field"><label for="f-pt">по</label><input id="f-pt" type="date" class="input" wire:model="f.period_to">@error('f.period_to')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
                <div class="field">
                    <label for="f-find">Что выявлено</label>
                    <textarea id="f-find" class="input" rows="3" wire:model="f.findings"></textarea>
                    <p class="muted small"><button type="button" class="btn btn-ghost btn-sm" wire:click="fillSummary">Подставить сводку из журнала за период</button>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="fillClean">Шаблон «аномалий не выявлено»</button>
                        Сначала откройте журнал доступа и посмотрите его сами, потом подставьте шаблон и допишите, если что-то показалось странным. Запись подтверждает, что просмотр был, поэтому автоматически она не создаётся.</p>
                </div>
                <div class="field"><label for="f-meas">Меры</label><textarea id="f-meas" class="input" rows="2" wire:model="f.measures"></textarea></div>
            @endif

            <div style="display:flex;gap:8px;margin-top:10px">
                <button type="button" class="btn btn-primary btn-sm" wire:click="save">Сохранить</button>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="close">Отмена</button>
            </div>
        </div>
    @endif

    <div class="card" style="overflow-x:auto">
        <h2 style="margin-top:0">{{ $data['title'] }} <span class="muted small">· записей за период: {{ $data['total'] }}</span></h2>
        <table class="table">
            <thead><tr>@foreach($data['headers'] as $h)<th>{{ $h }}</th>@endforeach<th></th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr wire:key="j{{ $r['id'] }}">
                    @foreach($r['cells'] as $c)<td class="small" style="white-space:pre-line">{{ $c }}</td>@endforeach
                    <td><button type="button" class="btn btn-ghost btn-sm" wire:click="edit('{{ $r['id'] }}')">Изменить</button></td>
                </tr>
            @empty
                <tr><td colspan="{{ max(1, count($data['headers'])) + 1 }}" class="muted">За выбранный период записей нет.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($data['total'] > 300)<p class="muted small">Показаны последние 300 записей. В PDF попадут все записи периода (до {{ \App\Support\Journals::PDF_LIMIT }}).</p>@endif
    </div>
</div>
