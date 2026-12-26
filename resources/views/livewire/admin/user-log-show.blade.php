<div>
    @include('admin._nav', ['active' => 'logs'])
    @php
        $title = $u->company?->name ?: ($u->executorProfile?->display_name ?: $u->name);
        $logo = $u->company?->logoPreviewUrl();
        $allOn = count($sel) === count($cats);
    @endphp

    <p style="margin:0 0 10px"><a class="btn btn-ghost btn-sm" href="{{ route('admin.logs') }}">← К списку пользователей</a></p>

    <div class="card" style="margin-bottom:16px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
        @if($logo)<a href="{{ $logo }}" target="_blank" rel="noopener"><img src="{{ $logo }}" alt="" style="width:56px;height:56px;object-fit:contain;border:1px solid var(--border);border-radius:8px;background:#fff"></a>@endif
        <div style="flex:1;min-width:220px">
            <h1 style="margin:0 0 4px">{{ $title }}</h1>
            <div class="muted small">{{ $u->name }} · {{ $u->email }} · с {{ $u->created_at->format('d.m.Y') }}@if($u->deleted_at) · <b>аккаунт удалён</b>@endif</div>
            <div style="margin-top:6px">
                @if($u->company)<span class="badge">компания{{ $u->company->verification_status ? ': '.(\App\Models\Company::STATUSES[$u->company->verification_status] ?? $u->company->verification_status) : '' }}</span>@endif
                @if($u->executorProfile)<span class="badge">исполнитель</span> <a class="small" href="{{ \App\Support\LegacyRoute::url('executors.show', $u->executorProfile->id) }}" target="_blank" rel="noopener">страница исполнителя ↗</a>@endif
            </div>
        </div>
    </div>

    @include('partials.flash')

    {{-- Сводка: профиль и всё, что пользователь разместил. Ниже — подробная лента действий. --}}
    @if($profile)
        <div class="card" style="margin-bottom:16px">
            <div class="between" style="align-items:flex-start;gap:12px;flex-wrap:wrap">
                <div>
                    <h2 style="margin:0 0 6px">Профиль исполнителя <span class="badge {{ $profile->badgeClass() }}">{{ $profile->statusLabel() }}</span></h2>
                    <div class="small">
                        @if($profileIncomplete)<span class="badge badge-warn">не заполнен</span> {{ $profileIncomplete }}@else<span class="badge badge-ok">заполнен</span>@endif
                        · email {!! $u->email_verified_at ? '<span class="badge badge-ok">подтверждён</span>' : '<span class="badge badge-warn">не подтверждён</span>' !!}
                        @if($profile->rejection_reason)<br>Причина отклонения: {{ $profile->rejection_reason }}@endif
                    </div>
                    <div class="small" style="margin-top:6px">
                        <b>Бесплатные первые дни:</b>
                        @if($profile->trial_used_at)
                            использованы {{ $profile->trial_used_at->format('d.m.Y H:i') }}@if($trialService) на «{{ $trialService->title }}» ({{ $trialService->ref }})@elseif($trialLog?->subject_id) на услугу, которой уже нет@endif
                            @if($trialLog?->details)<span class="muted">— {{ isset($trialLog->details['until']) ? 'до '.\Illuminate\Support\Carbon::parse($trialLog->details['until'])->format('d.m.Y') : '' }}{{ isset($trialLog->details['bonus_days']) ? 'прибавлены к оплате ('.$trialLog->details['bonus_days'].' дн.)' : '' }}</span>@endif
                        @elseif($trialAvailable)
                            <span class="badge badge-ok">доступны</span>
                        @else
                            <span class="badge badge-warn">недоступны</span> <span class="muted">{{ $profile->status !== 'approved' ? 'пока профиль не одобрен' : 'были оплаты' }}</span>
                        @endif
                    </div>
                </div>
                <div class="actions" style="margin:0">
                    @if(in_array($profile->status, ['draft', 'rejected'], true) && ! $profileIncomplete)
                        <button type="button" class="btn btn-outline btn-sm" wire:click="sendProfileToReview" data-confirm="Отправить профиль на проверку за исполнителя?">Отправить на проверку</button>
                    @endif
                    @if(in_array($profile->status, ['draft', 'pending', 'rejected'], true) && ! $profileIncomplete)
                        <button type="button" class="btn btn-primary btn-sm" wire:click="approveProfile" data-confirm="Одобрить профиль «{{ $profile->display_name }}»?">Одобрить профиль</button>
                    @endif
                    @if($profile->trial_used_at && ! $execPayments->whereIn('status', ['paid', 'partially_refunded', 'refunded'])->count())
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="resetTrial" data-confirm="Вернуть исполнителю бесплатные первые дни?">Вернуть бесплатные дни</button>
                    @endif
                    <a class="btn btn-ghost btn-sm" href="{{ \App\Support\LegacyRoute::url('admin.executors', ['status' => $profile->status, 'search' => $profile->display_name]) }}">В «Исполнителях»</a>
                </div>
            </div>

            <h3 style="margin:16px 0 6px">Услуги · {{ $services->count() }}</h3>
            @if($services->isEmpty())<p class="muted small">Услуг нет.</p>@else
            <div class="table-wrap"><table>
                <thead><tr><th>Услуга</th><th>Реф</th><th>Состояние</th><th>Оплачено до</th><th>Впервые опубликована</th><th></th></tr></thead>
                <tbody>@foreach($services as $s) @php [$sl, $sc] = $s->state(); @endphp
                    <tr wire:key="us{{ $s->id }}">
                        <td>{{ $s->title }}@if($s->moderation_note)<span class="sub">{{ $s->moderation_note }}</span>@endif</td>
                        <td class="small"><code>{{ $s->ref }}</code></td>
                        <td><span class="badge {{ $sc }}">{{ $sl }}</span></td>
                        <td class="small">{{ $s->paid_until?->format('d.m.Y') ?? '—' }}</td>
                        <td class="small">{{ $s->first_published_at?->format('d.m.Y') ?? '—' }}</td>
                        <td class="right"><a class="link-btn small" href="{{ \App\Support\LegacyRoute::url('admin.services', ['status' => 'all', 'search' => $s->ref]) }}">Открыть</a></td>
                    </tr>
                @endforeach</tbody>
            </table></div>@endif

            @if($execPayments->isNotEmpty())
                <h3 style="margin:16px 0 6px">Оплаты услуг · {{ $execPayments->count() }}</h3>
                <div class="table-wrap"><table>
                    <thead><tr><th>Дата</th><th>Услуга</th><th>Срок</th><th class="right">Сумма</th><th>Статус</th></tr></thead>
                    <tbody>@foreach($execPayments as $pay)
                        <tr wire:key="ep{{ $pay->id }}">
                            <td class="small">{{ ($pay->paid_at ?? $pay->created_at)->format('d.m.Y H:i') }}</td>
                            <td class="small">{{ $pay->service?->title ?? (((array) $pay->meta)['service_title'] ?? '—') }}</td>
                            <td class="small">{{ $pay->months }} × {{ ((array) $pay->meta)['period_days'] ?? 30 }} дн.@if(! empty(((array) $pay->meta)['bonus_days'])) + {{ ((array) $pay->meta)['bonus_days'] }} беспл.@endif</td>
                            <td class="right">{{ \App\Support\Money::format($pay->amount_kopecks) }}</td>
                            <td><span class="badge">{{ \App\Models\ExecutorPayment::STATUSES[$pay->status] ?? $pay->status }}</span></td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </div>
    @endif

    @if($u->company)
        <div class="card" style="margin-bottom:16px">
            <h2 style="margin:0 0 6px">Компания «{{ $u->company->name }}» <span class="badge {{ $u->company->badgeClass() }}">{{ $u->company->statusLabel() }}</span></h2>
            <p class="small" style="margin:0"><a href="{{ route('admin.companies', ['status' => $u->company->verification_status, 'search' => $u->company->inn ?: $u->company->name]) }}">Открыть в «Компаниях»</a></p>
            <h3 style="margin:16px 0 6px">Вакансии · {{ $vacancies->count() }}</h3>
            @if($vacancies->isEmpty())<p class="muted small">Вакансий нет.</p>@else
            <div class="table-wrap"><table>
                <thead><tr><th>Вакансия</th><th>Реф</th><th>Статус</th><th>До</th><th></th></tr></thead>
                <tbody>@foreach($vacancies as $v)
                    <tr wire:key="uv{{ $v->id }}">
                        <td>{{ $v->title }}</td>
                        <td class="small"><code>{{ $v->ref }}</code></td>
                        <td><span class="badge {{ $v->badgeClass() }}">{{ $v->statusLabel() }}</span></td>
                        <td class="small">{{ $v->expires_at?->format('d.m.Y') ?? '—' }}</td>
                        <td class="right"><a class="link-btn small" href="{{ \App\Support\LegacyRoute::url('admin.vacancies.edit', $v->id) }}">Открыть</a></td>
                    </tr>
                @endforeach</tbody>
            </table></div>@endif
            @if($companyPayments->isNotEmpty())
                <h3 style="margin:16px 0 6px">Оплаты компании · {{ $companyPayments->count() }}</h3>
                <div class="table-wrap"><table>
                    <thead><tr><th>Дата</th><th>Что</th><th class="right">Сумма</th><th>Статус</th></tr></thead>
                    <tbody>@foreach($companyPayments as $pay)
                        <tr wire:key="cp{{ $pay->id }}">
                            <td class="small">{{ ($pay->paid_at ?? $pay->created_at)->format('d.m.Y H:i') }}</td>
                            <td class="small">{{ \App\Models\Payment::PURPOSES[$pay->purpose] ?? $pay->purpose }}</td>
                            <td class="right">{{ \App\Support\Money::format($pay->amount_kopecks) }}</td>
                            <td><span class="badge">{{ \App\Models\Payment::STATUSES[$pay->status] ?? $pay->status }}</span></td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </div>
    @endif

    @if($requests->isNotEmpty())
        <div class="card" style="margin-bottom:16px">
            <h2 style="margin:0 0 6px">Заявки заказчика · {{ $requests->count() }}</h2>
            <div class="table-wrap"><table>
                <thead><tr><th>Заявка</th><th>Реф</th><th>Состояние</th><th>Создана</th><th>До</th><th></th></tr></thead>
                <tbody>@foreach($requests as $r) @php [$rl, $rc] = $r->stateLabel(); @endphp
                    <tr wire:key="ur{{ $r->id }}">
                        <td>{{ $r->title }}@if($r->moderation_note)<span class="sub">{{ $r->moderation_note }}</span>@endif</td>
                        <td class="small"><code>{{ $r->ref }}</code></td>
                        <td><span class="badge {{ $rc }}">{{ $rl }}</span></td>
                        <td class="small">{{ $r->created_at->format('d.m.Y') }}</td>
                        <td class="small">{{ $r->expires_at?->format('d.m.Y') ?? '—' }}</td>
                        <td class="right"><a class="link-btn small" href="{{ \App\Support\LegacyRoute::url('admin.requests', ['status' => 'all', 'search' => $r->ref]) }}">Открыть</a></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        </div>
    @endif

    <h2 style="margin:22px 0 10px">Действия пользователя</h2>

    @if($pendingRefunds)
        <div class="alert alert-warn">Есть нерассмотренные заявки на возврат: {{ $pendingRefunds }}. <a href="{{ route('admin.finance') }}">Рассмотреть в «Финансах»</a>.</div>
    @endif

    <div class="card ul-filters" style="margin-bottom:16px">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px">
            <b style="margin-right:6px">Период:</b>
            @foreach($periods as $k => $l)
                <button type="button" class="btn btn-sm {{ $period === $k ? 'btn-primary' : 'btn-ghost' }}" wire:click="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
            @if($period === 'custom')
                <input type="date" class="input" style="width:auto" wire:model.live="from" aria-label="С">
                <input type="date" class="input" style="width:auto" wire:model.live="to" aria-label="По">
            @endif
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <button type="button" class="btn btn-sm btn-outline" wire:click="toggleAll">{{ $allOn ? 'Выключить все' : 'Включить все' }}</button>
            @foreach($cats as $key => [$label, $color])
                <label class="ul-chip {{ in_array($key, $sel, true) ? 'on' : '' }}" style="--c:{{ $color }}">
                    <input type="checkbox" value="{{ $key }}" wire:model.live="sel">
                    <i></i>{{ $label }}
                </label>
            @endforeach
        </div>
        <p class="muted small" style="margin:10px 0 0">Покупки + возвраты, жалобы и т. д. — отмечайте нужные галочки. Содержимое переписок здесь не показывается: только количество сообщений.</p>
    </div>

    @if($error)<div class="alert alert-err">{{ $error }}</div>@endif

    @if($events->isEmpty())
        <div class="card muted">{{ count($sel) === 0 ? 'Все фильтры выключены. Отметьте нужные виды действий или нажмите «Включить все».' : 'За выбранный период по выбранным фильтрам ничего нет.' }}</div>
    @else
        <div class="ul-line">
            @php $day = null; @endphp
            @foreach($events as $e)
                @php
                    $d = $e['at']->format('d.m.Y');
                    [$clabel, $ccolor] = $cats[$e['cat']];
                @endphp
                @if($d !== $day)
                    @php $day = $d; @endphp
                    <h3 class="ul-day">{{ $e['at']->translatedFormat('j F Y') }}, {{ $e['at']->translatedFormat('l') }}</h3>
                @endif
                <div class="ul-ev" style="--c:{{ $ccolor }}">
                    <div class="ul-time">{{ $e['at']->format('H:i') }}</div>
                    <div class="ul-body">
                        <div class="ul-head">
                            <span class="ul-cat">{{ $clabel }}</span>
                            @if($e['url'])<a href="{{ $e['url'] }}" target="_blank" rel="noopener"><b>{{ $e['title'] }}</b> ↗</a>@else<b>{{ $e['title'] }}</b>@endif
                            @if($e['badge'])<span class="badge">{{ $e['badge'] }}</span>@endif
                        </div>
                        @if($e['text'])<div class="ul-text">{{ $e['text'] }}</div>@endif
                        @if($e['thumbs'])
                            <div class="ul-thumbs">
                                @foreach($e['thumbs'] as $t)
                                    @if($t['src'])
                                        @if($t['href'] && ! $t['removed'])<a href="{{ $t['href'] }}" target="_blank" rel="noopener" title="Открыть на странице пользователя"><img src="{{ $t['src'] }}" alt=""></a>
                                        @else<span class="gone" title="{{ $t['removed'] ? 'Фото убрано или не прошло проверку' : 'Пока недоступно на странице' }}"><img src="{{ $t['src'] }}" alt=""><em>убрано</em></span>@endif
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        @if($hasMore)<p style="text-align:center"><button type="button" class="btn btn-outline" wire:click="more">Показать ещё</button></p>@endif
    @endif
</div>
