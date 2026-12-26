<div>
    @include('admin._nav', ['active' => 'finance'])
    <div class="between" style="margin-bottom:20px">
        <h1 style="margin:0">Финансы</h1>
        <select class="input" style="width:auto" wire:model.live="period" aria-label="Период">
            @foreach($periods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        </select>
    </div>
    @if($period === 'custom')
        <div class="card" style="margin-bottom:18px">
            <div class="row">
                <div class="field">
                    <label for="fromD">С даты</label>
                    <input id="fromD" type="date" class="input" wire:model.live="from">
                    @error('from')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="toD">По дату</label>
                    <input id="toD" type="date" class="input" wire:model.live="to">
                    @error('to')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
    @endif
    @include('partials.flash')

    {{-- Поиск по номеру счёта (SL-2026-E000008): показываем только этот платёж и его возвраты, без сводок --}}
    @php $__inv = (bool) preg_match('/^SL-\d{4}-E?\d+$/iu', trim($search)); @endphp
    @if($__inv)
        <div class="card" style="margin-bottom:18px">
            <div class="between">
                <h2 style="margin:0">Счёт {{ strtoupper(trim($search)) }}</h2>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('search', '')">Вся сводка</button>
            </div>
            <p class="muted small" style="margin:6px 0 0">Платёж и его возвраты за всё время. Вернуть деньги — кнопкой «Вернуть» в строке платежа.</p>
        </div>
    @else

    @if(config('services.payments.driver') === 'fake')
        <div class="alert alert-warn small">Сейчас включена <b>тестовая оплата</b>: возврат фиксируется в системе, но деньги реально не отправляются. После подключения платёжного провайдера возврат нужно будет передавать в его API.</div>
    @endif

    <div class="grid grid-4" style="margin-bottom:24px">
        <div class="card stat"><b>{{ \App\Support\Money::format($totals['net_income']) }}</b><span>чистый доход (оказанные услуги минус налог при покупке)</span></div>
        <div class="card stat"><b>{{ \App\Support\Money::format($totals['tax']) }}</b><span>налог с покупок за период</span><small class="muted" style="display:block">{{ rtrim(rtrim(number_format(\App\Services\FinanceService::taxRates()['ind'], 1, ',', ''), '0'), ',') }}% с физлиц: {{ \App\Support\Money::format($totals['tax_ind']) }}; {{ rtrim(rtrim(number_format(\App\Services\FinanceService::taxRates()['ent'], 1, ',', ''), '0'), ',') }}% с юрлиц и ИП: {{ \App\Support\Money::format($totals['tax_ent']) }}</small></div>
        <div class="card stat"><b>{{ \App\Support\Money::format($totals['pending']) }}</b><span>в ожидании сейчас</span></div>
        <div class="card stat"><b>{{ \App\Support\Money::format($totals['disputed']) }}</b><span>спорные (неиспользованное, можно вернуть)</span></div>
        <div class="card stat"><b>{{ \App\Support\Money::format($totals['gross']) }}</b><span>получено</span></div>
        <div class="card stat"><b>{{ \App\Support\Money::format($totals['refunded']) }}</b><span>возвращено</span></div>
        <div class="card stat"><b>{{ $totals['count'] }}</b><span>оплаченных платежей</span></div>
    </div>
    <p class="muted small" style="margin:-12px 0 18px"><b>Налог</b> — налог на профессиональный доход с покупок (оплат за вычетом возвратов) в выбранном периоде: 4%, если плательщик физлицо (самозанятый), и 6%, если юрлицо или ИП. <b>Чистый доход (выручка)</b> — оказанные за период услуги ({{ \App\Support\Money::format($totals['available']) }}) минус налог, начисленный при покупке этих услуг (он мог быть в другом периоде, поэтому налог и чистый доход — разные расчёты). «Получено» и «возвращено» — за выбранный период. «Доход» — услуги, оказанные за период: размещённая вакансия, то есть использованная публикация, по цене, за которую она куплена (в пакете из нескольких вакансий каждая стоит дешевле). «В ожидании» (вакансии на модерации) и «спорные» (неиспользованные публикации и дни, за которые клиент вправе вернуть деньги) — на сегодня, за всё время.</p>
    <div class="card" style="margin-bottom:20px">
        <b>Сверка за всё время</b>
        <p class="muted small" style="margin:4px 0 0">Получено {{ \App\Support\Money::format($reconcile['gross']) }} − возвращено {{ \App\Support\Money::format($reconcile['refunded']) }} = доход {{ \App\Support\Money::format($reconcile['income']) }} + в ожидании {{ \App\Support\Money::format($reconcile['pending']) }} + спорные {{ \App\Support\Money::format($reconcile['disputed']) }}.
            @if($reconcile['gap'] === 0)<span style="color:var(--ok)">Расхождений нет.</span>@else<span style="color:var(--danger,#c0392b)">Расхождение {{ \App\Support\Money::format(abs($reconcile['gap'])) }}: эти деньги не попали ни в одну часть, сообщите разработчику.</span>@endif
        </p>
    </div>
    @if($refundRequests->isNotEmpty())
        <div class="card" style="margin-bottom:20px">
            <h3 style="margin-bottom:6px">Заявки на возврат ({{ $refundRequests->count() }})</h3>
            <p class="muted small" style="margin:0 0 10px">Ответить нужно в течение 10 дней. Одобрение оформляет возврат и отзывает неиспользованные услуги. Если из пакета вакансий уже использована часть, возвращается сумма «оплачено минус использованные вакансии по полной цене одной вакансии» (она выделена в строке заявки).</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Подана</th><th>Компания</th><th>Платёж</th><th>Причина</th><th></th></tr></thead>
                <tbody>
                @foreach($refundRequests as $rq)
                    <tr wire:key="rq{{ $rq->id }}">
                        <td>{{ $rq->created_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $rq->company?->name ?? 'Удалённый аккаунт (обезличено)' }} <span class="muted small">ИНН {{ $rq->company?->inn }}</span>@if($rq->company?->user_id)<br><a class="small" href="{{ route('admin.logs.user', ['user' => $rq->company->user_id, 'f' => 'refund']) }}" target="_blank" rel="noopener">Логи: возвраты ↗</a>@endif</td>
                        <td>{{ \App\Models\Payment::PURPOSES[$rq->payment?->purpose] ?? '' }} · {{ \App\Support\Money::format($rq->payment?->refundable() ?? 0) }}
                            @if($rq->offer_calc)
                                <div class="refund-offer"><b>К возврату по условиям: {{ \App\Support\Money::format((int) $rq->offer_calc['amount']) }}</b><br>
                                    <span class="small">Оплачено {{ \App\Support\Money::format((int) $rq->offer_calc['paid']) }} − использовано {{ $rq->offer_calc['used'] }}: {{ implode(' + ', $rq->offer_calc['parts'] ?? []) }} = {{ \App\Support\Money::format((int) $rq->offer_calc['deduct']) }}</span></div>
                            @endif
                        </td>
                        <td class="small">{{ $rq->reason ?: '—' }}</td>
                        <td class="right">
                            <button type="button" class="btn btn-primary btn-sm" wire:click="approveRequest('{{ $rq->id }}')" data-confirm="Вернуть деньги по этой заявке?">Одобрить</button>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="startRejectRequest('{{ $rq->id }}')">Отказать</button>
                        </td>
                    </tr>
                    @if($rejectRequestId === $rq->id)
                        <tr wire:key="rr{{ $rq->id }}"><td colspan="5">
                            <x-textarea req label="Причина отказа (увидит компания)" name="requestNote" wire:model="requestNote" style="min-height:70px" />
                            <div class="actions"><button type="button" class="btn btn-danger btn-sm" wire:click="rejectRequest">Отказать</button></div>
                        </td></tr>
                    @endif
                @endforeach
                </tbody>
            </table></div>
        </div>
    @endif
    @if($disputed->isNotEmpty())
        <div class="card" style="margin-bottom:20px">
            <h3 style="margin-bottom:6px">Спорные суммы: {{ \App\Support\Money::format($totals['disputed']) }}</h3>
            <p class="muted small" style="margin:0 0 10px">Деньги за то, что клиент не использовал: месячные подписки без единой публикации, неиспользованные публикации разовых пакетов и неиспользованные дни приоритета. Клиент вправе потребовать возврат в любой момент (у него в кабинете есть кнопка «Вернуть»), поэтому эти суммы не входят ни в чистый доход, ни в «в ожидании». Для неиспользованной подписки, если возврата не будет, можно нажать «Признать доходом».</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Оплачен</th><th>Компания</th><th>За что</th><th class="right">Можно вернуть</th><th></th></tr></thead>
                <tbody>
                @foreach($disputed as $dp)
                    @php $dpay = $dp['payment']; @endphp
                    <tr wire:key="dp{{ $dpay->id }}">
                        <td>{{ $dpay->paid_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $dpay->company?->name ?? 'Удалённый аккаунт (обезличено)' }} <span class="muted small">ИНН {{ $dpay->company?->inn }}</span>@if($dpay->company?->user_id)<br><a class="small" href="{{ route('admin.logs.user', ['user' => $dpay->company->user_id, 'f' => 'purchase,refund']) }}" target="_blank" rel="noopener">Логи: покупки и возвраты ↗</a>@endif</td>
                        <td>
                            @if($dp['kind'] === 'subscription')Подписка на месяц, публикаций не использовано
                            @elseif($dp['kind'] === 'plan')Пакет вакансий: {{ $dp['units'] }} {{ trans_choice('неиспользованная публикация|неиспользованные публикации|неиспользованных публикаций', $dp['units']) }}
                            @else Продвижение: {{ $dp['units'] }} {{ trans_choice('неиспользованный день|неиспользованных дня|неиспользованных дней', $dp['units']) }}@endif
                            <span class="muted small">из {{ \App\Support\Money::format($dpay->amount_kopecks) }}</span>
                        </td>
                        <td class="right"><b>{{ \App\Support\Money::format($dp['kopecks']) }}</b></td>
                        <td class="right">
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="startRefund('{{ $dpay->id }}', 'company', {{ $dp['kopecks'] }})">Вернуть</button>
                            @if($dp['kind'] === 'subscription')<button type="button" class="btn btn-ghost btn-sm" wire:click="clearDispute('{{ $dpay->id }}')" data-confirm="Признать эту сумму доходом? Вернуть деньги потом можно будет только возвратом платежа.">Признать доходом</button>@endif
                        </td>
                    </tr>
                    @if($refundPayment && $refundOrigin === 'disputed' && $refundSource === 'company' && $refundPayment->id === (string) $dpay->id)
                        @include('livewire.admin._refund-form', ['colspan' => 5])
                    @endif
                @endforeach
                </tbody>
            </table></div>
        </div>
    @endif
    <div class="card" style="margin-bottom:20px">
        <h3 style="margin-bottom:6px">Когда деньги становятся доходом</h3>
        <p class="muted small" style="margin:0 0 8px"><b>Чистый доход за период</b> — часть услуг, оказанная в выбранные даты, даже если оплата была раньше (например, дни приоритета, купленные месяц назад и применённые сегодня). «Получено» и «возвращено» считаются по дате движения денег. <b>В ожидании</b> — сколько всего ещё не оказано по всем оплатам на сегодня: услуга не завершена, и по ней возможен возврат. <b>Спорные</b> — деньги за неиспользованное: месячные подписки без публикаций, неиспользованные публикации пакетов и дни приоритета; клиент может вернуть их кнопкой в кабинете.</p>
        <ul class="small" style="margin:0 0 8px 18px">
            <li><b>Пакет публикаций:</b> каждая публикация считается отдельно, её доля (цена пакета ÷ число публикаций) становится доходом, когда вакансия отработала свой срок ({{ config('slonj.vacancy_days', 21) }} дн.). Пока вакансия на модерации или размещена, а также пока публикация не использована, деньги за неё в ожидании. Неиспользованные публикации становятся доходом, когда пакет истекает. Пакет из нескольких вакансий по условиям v2 после первой использованной публикации: сумма «оплачено минус использованные вакансии по полной цене одной вакансии» остаётся спорной (клиент вправе запросить её возврат) и становится доходом при истечении пакета; остальное становится доходом, когда закончится срок первой вакансии пакета.</li>
            <li><b>Подписка на месяц:</b> {{ \App\Services\FinanceService::holdDays('subscription') }} дней с оплаты, затем весь платёж.</li>
            <li><b>Годовая подписка:</b> делится на 12 равных частей; каждая часть становится доходом через месяц после предыдущей (первая — через месяц после оплаты).</li>
            <li><b>Дни приоритета:</b> каждые сутки становятся доходом через 24 часа после начала. Неиспользованные дни остаются в ожидании, пока их не применят или не истечёт пакет.</li>
            <li><b>Услуги исполнителей:</b> оплата за 1, 3 или 6 месяцев делится на столько же частей; каждая часть — доход через месяц после предыдущей.</li>
        </ul>
        <p class="muted small" style="margin:0">«Получено» = чистый доход + в ожидании + возвраты. Период выбирает платежи по дате оплаты; прогноз ниже от периода не зависит.</p>
    </div>

    @php
        $fc = $forecast;
    @endphp
    <div class="card table-wrap" style="margin-bottom:24px">
        <div class="between">
            <h3 style="margin:0">Ожидаемый чистый доход</h3>
            <b style="font-size:1.2rem">{{ \App\Support\Money::format($fc['total']) }}</b>
        </div>
        <p class="muted small" style="margin:6px 0 12px">Прогноз по уже оплаченным платежам: что и когда станет чистым доходом, если никто ничего не отменит и не потребует возврата. Не зависит от выбранного периода.@if($fc['first']) Ближайшее поступление — {{ $fc['first']->format('d.m.Y') }}, последнее — {{ $fc['last']->format('d.m.Y') }}.@endif</p>
        @if($fc['months'] || $fc['undated'])
            <table>
                <thead><tr><th>Когда</th><th class="right">Пакеты вакансий</th><th class="right">Подписки</th><th class="right">Приоритет</th><th class="right">Исполнители</th><th class="right">Итого</th></tr></thead>
                <tbody>
                @foreach($fc['months'] as $ym => $row)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $ym)->translatedFormat('F Y') }}</td>
                        <td class="right">{{ $row['plan'] ? \App\Support\Money::format($row['plan']) : '—' }}</td>
                        <td class="right">{{ $row['subscription'] ? \App\Support\Money::format($row['subscription']) : '—' }}</td>
                        <td class="right">{{ $row['boost'] ? \App\Support\Money::format($row['boost']) : '—' }}</td>
                        <td class="right">{{ ($row['executor'] ?? 0) ? \App\Support\Money::format($row['executor']) : '—' }}</td>
                        <td class="right"><b>{{ \App\Support\Money::format($row['total']) }}</b></td>
                    </tr>
                @endforeach
                @if($fc['undated'])
                    <tr>
                        <td>Без точной даты <span class="muted small">(свободные дни приоритета и публикации без срока: станут доходом, когда их применят, или когда истечёт пакет)</span></td>
                        <td class="right">—</td><td class="right">—</td>
                        <td class="right">{{ \App\Support\Money::format($fc['undated']) }}</td><td class="right">—</td>
                        <td class="right"><b>{{ \App\Support\Money::format($fc['undated']) }}</b></td>
                    </tr>
                @endif
                </tbody>
            </table>
        @else
            <p class="muted">Ожидающих платежей нет.</p>
        @endif
    </div>

    @if($totals['byPurpose'])
        <div class="card table-wrap">
            <h3>Доход по видам услуг</h3>
            <table>
                <thead><tr><th>Услуга</th><th>Получено</th><th>Возвращено</th><th>В ожидании</th><th>Доход до налога</th><th>Налог</th><th>Чистый доход</th></tr></thead>
                <tbody>
                @foreach($totals['byPurpose'] as $purpose => $row)
                    <tr>
                        <td>{{ \App\Models\Payment::PURPOSES[$purpose] ?? $purpose }}</td>
                        <td>{{ \App\Support\Money::format($row['gross']) }}</td>
                        <td>{{ \App\Support\Money::format($row['refunded']) }}</td>
                        <td>{{ \App\Support\Money::format($row['pending'] ?? 0) }}</td>
                        <td>{{ \App\Support\Money::format($row['available'] ?? $row['net']) }}</td>
                        <td>{{ \App\Support\Money::format($row['tax'] ?? 0) }}</td>
                        <td><b>{{ \App\Support\Money::format($row['net_income'] ?? ($row['available'] ?? $row['net'])) }}</b></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="card table-wrap" style="margin-top:24px">
        <h3>Оплаты исполнителей</h3>
        <p class="muted small">Оплата размещения услуг делится по месяцам: за 3 месяца — 3 части, за 6 — 6 частей. Каждая часть становится доходом через месяц после предыдущей. Возвраты по этим оплатам в этой версии оформляются вручную (статус платежа или поле «возвращено»).</p>
        @if($executorPayments->isEmpty())
            <p class="muted">За выбранный период оплат нет.</p>
        @else
            <table>
                <thead><tr><th>Дата</th><th>Исполнитель / услуга</th><th>Срок</th><th class="right">Сумма</th><th class="right">Уже доход</th><th class="right">В ожидании</th><th>Части</th></tr></thead>
                <tbody>
                @foreach($executorPayments as $e)
                    @php $st = app(\App\Services\FinanceService::class)->executorState($e); @endphp
                    <tr>
                        <td>{{ $e->paid_at->format('d.m.Y') }}</td>
                        <td>{{ $e->profile?->display_name ?? 'Удалённый аккаунт (обезличено)' }}<div class="muted small">{{ $e->profile ? ($e->service?->title ?? 'услуга удалена') : '—' }}</div></td>
                        <td>{{ $e->months }} мес.</td>
                        <td class="right">{{ \App\Support\Money::format($e->amount_kopecks) }}@if(\App\Services\FinanceService::executorRefunded($e))<div class="muted small">возвращено {{ \App\Support\Money::format(\App\Services\FinanceService::executorRefunded($e)) }}</div>@endif</td>
                        <td class="right">{{ \App\Support\Money::format($st['earned']) }}</td>
                        <td class="right">{{ \App\Support\Money::format($st['pending']) }}</td>
                        <td>{{ $st['done'] }} из {{ $st['parts'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @endif

    <h2 style="margin-top:28px">Операции</h2>
    <div class="row" style="margin-bottom:18px">
        {{-- Каждый выпадающий список в своей обёртке: скрипт оформления (dropdown.js) вставляет рядом с ним свой элемент, и без обёртки Livewire пересоздаёт поле поиска, а фокус пропадает. --}}
        <span style="display:contents"><select class="input" wire:model.live="kind" aria-label="Тип операций">
            <option value="all">Все операции</option>
            <option value="purchases">Покупки</option>
            <option value="refunds">Возвраты</option>
            <option value="unpaid">Неоплаченные и отменённые</option>
        </select></span>
        <span style="display:contents"><select class="input" wire:model.live="purpose" aria-label="За что оплата">
            <option value="all">Любое назначение</option>
            @foreach(\App\Models\Payment::PURPOSES as $pk => $pl)<option value="{{ $pk }}">{{ $pl }}</option>@endforeach
        </select></span>
        <span style="display:contents"><select class="input" wire:model.live="status" aria-label="Статус">
            <option value="all">Любой статус</option>
            @foreach(\App\Models\Payment::STATUSES as $sk => $sl)<option value="{{ $sk }}">{{ $sl }}</option>@endforeach
        </select></span>
        <input class="input" type="search" placeholder="Компания, исполнитель или ИНН" wire:key="search-finance" wire:model.live.debounce.400ms="search">
        @if(! $errors->has('from') && ! $errors->has('to'))
            @php
                $pdfQuery = ['period' => $period, 'from' => $from, 'to' => $to, 'kind' => $kind, 'search' => $search, 'purpose' => $this->purpose, 'status' => $this->status];
            @endphp
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.finance.ledger-pdf', $pdfQuery) }}" title="Операции выбранного периода и фильтра">⬇ Операции PDF</a>
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.finance.invoices-pdf', $pdfQuery) }}" title="Инвойсы по всем оплаченным операциям периода, по одному на странице">⬇ Все инвойсы PDF</a>
        @endif
    </div>

    <div class="card table-wrap">
        <table>
            <thead><tr><th>Дата</th><th>Плательщик</th><th>Операция</th><th class="right">Сумма</th><th>Статус</th><th></th></tr></thead>
            @forelse($ledger as $row)
                @php
                    $isRefund = $row->kind === 'refund';
                @endphp
                <tbody wire:key="{{ $row->kind }}{{ $row->source }}{{ $row->id }}">
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($row->at)->format('d.m.Y H:i') }}</td>
                        <td>{{ $row->company_name }}<div class="muted small">@if($row->source === 'executor')исполнитель · @endif ИНН {{ $row->inn }}</div></td>
                        <td>
                            @if($isRefund)<b>Возврат</b> · @endif{{ \App\Models\Payment::PURPOSES[$row->purpose] ?? $row->purpose }}
                            <div class="muted small">счёт {{ $row->payment_number ? 'SL-'.\Illuminate\Support\Carbon::parse($row->paid_at ?? $row->at)->format('Y').'-'.($row->source === 'executor' ? 'E' : '').str_pad((string) $row->payment_number, 6, '0', STR_PAD_LEFT) : '№'.$row->payment_id }}@if($row->source === 'executor' && ! $isRefund && str_ends_with((string) $row->period, 'm')) · {{ rtrim($row->period, 'm') }} мес.@endif @if($row->note) · {{ $row->note }}@endif</div>
                        </td>
                        <td class="right">
                            @if($isRefund)<span class="amt-neg">−{{ \App\Support\Money::format($row->amount) }}</span>
                            @else{{ \App\Support\Money::format($row->amount) }}
                                @if($row->refunded)<div class="muted small">возвращено {{ \App\Support\Money::format($row->refunded) }}</div>@endif
                            @endif
                        </td>
                        <td>
                            @if($isRefund)<span class="badge badge-muted">возврат</span>
                            @else
                                @php
                                    $holdUntil = null;
                                    $holdNote = null;
                                    if ($row->paid_at && in_array($row->status, ['paid', 'partially_refunded'], true)) {
                                        $paidAt = \Illuminate\Support\Carbon::parse($row->paid_at);
                                        if ($row->source === 'executor') {
                                            $doneM = min((int) rtrim($row->period, 'm'), (int) floor($paidAt->diffInMonths(now(), true)));
                                            $holdNote = 'по месяцам: доступно '.$doneM.' из '.(int) rtrim($row->period, 'm');
                                        } elseif ($row->purpose === 'boost') {
                                            $holdNote = 'сутки учитываются по мере использования';
                                        } elseif ($row->purpose === 'plan') {
                                            $holdNote = 'по публикациям: каждая — после окончания срока вакансии';
                                        } elseif ($row->purpose === 'subscription' && $row->period === 'year') {
                                            $doneParts = min(12, (int) floor($paidAt->diffInMonths(now(), true)));
                                            $holdNote = 'по 1/12 в месяц: доступно '.$doneParts.' из 12, всего до '.$paidAt->copy()->addMonths(12)->format('d.m.Y');
                                        } else {
                                            $holdUntil = $paidAt->copy()->addDays(\App\Services\FinanceService::holdDays($row->purpose));
                                        }
                                    }
                                @endphp
                                @if($holdUntil && $holdUntil->isFuture())<div class="muted small" style="margin-bottom:4px"><span class="badge badge-hold">в ожидании до {{ $holdUntil->format('d.m.Y') }}</span></div>@endif
                                @if($holdNote)<div class="muted small" style="margin-bottom:4px"><span class="badge badge-hold">{{ $holdNote }}</span></div>@endif
                            <span class="badge {{ ['paid' => 'badge-ok', 'pending' => 'badge-warn', 'failed' => 'badge-muted', 'partially_refunded' => 'badge-warn', 'refunded' => 'badge-danger'][$row->status] ?? 'badge-muted' }}">{{ \App\Models\Payment::STATUSES[$row->status] ?? $row->status }}</span>@endif
                        </td>
                        <td class="right">
                            @if(! $isRefund && $row->status !== 'failed')
                                <a class="btn btn-ghost btn-sm" href="{{ $row->source === 'executor' ? \App\Support\LegacyRoute::url('admin.finance.executor-invoice', $row->id) : route('admin.finance.invoice', $row->id) }}" title="Инвойс по операции в PDF">PDF</a>
                            @endif
                            @if(! $isRefund && $row->status === 'pending')
                                <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelPending('{{ $row->id }}', '{{ $row->source }}')" data-confirm="Отменить неоплаченную операцию?">Отменить</button>
                            @endif
                            @if(! $isRefund && in_array($row->status, ['paid', 'partially_refunded'], true))
                                <button type="button" class="btn btn-ghost btn-sm" wire:click="startRefund('{{ $row->id }}', '{{ $row->source }}')">Вернуть</button>
                            @endif
                        </td>
                    </tr>
                    @if($refundPayment && ! $isRefund && $refundOrigin === 'ledger' && $refundPayment->id === (string) $row->id && $refundSource === $row->source)
                        @include('livewire.admin._refund-form', ['colspan' => 6])
                    @endif
                </tbody>
            @empty
                <tbody><tr><td colspan="6" class="muted">Операций не найдено.</td></tr></tbody>
            @endforelse
        </table>
    </div>

    {{ $ledger->links() }}

    @if(! $__inv && $destroyedPayments->isNotEmpty())
        <div class="card table-wrap" style="margin-top:24px">
            <h3>Платежи уничтоженных аккаунтов (обезличено)</h3>
            <p class="muted small">Аккаунты уничтожены по требованию закона, имя и почта удалены. Сведения об оплатах хранятся 5 лет для налогового учёта. В итоги выше эти платежи не входят.</p>
            <table>
                <thead><tr><th>Дата оплаты</th><th>Назначение</th><th>Статус</th><th class="right">Сумма</th><th class="right">Возвращено</th><th>Аккаунт уничтожен</th></tr></thead>
                <tbody>
                @foreach($destroyedPayments as $dp)
                    <tr><td>{{ \Illuminate\Support\Carbon::parse($dp['paid_at'])->format('d.m.Y') }}</td><td>{{ \App\Models\Payment::PURPOSES[$dp['purpose']] ?? ($dp['purpose'] === 'executor' ? 'Услуги исполнителя' : $dp['purpose']) }}</td><td>{{ $dp['status'] }}</td><td class="right">{{ \App\Support\Money::format($dp['amount_kopecks']) }}</td><td class="right">{{ \App\Support\Money::format($dp['refunded_kopecks']) }}</td><td>{{ \Illuminate\Support\Carbon::parse($dp['destroyed_at'])->format('d.m.Y') }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
