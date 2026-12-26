<div>
    @include('admin._nav', ['active' => 'companies'])
    <h1>Компании</h1>
    @include('partials.flash')

    <div class="row" style="margin-bottom:18px">
        {{-- Обёртка нужна выпадающему списку (public/js/dropdown.js вставляет рядом свой элемент): без неё Livewire при обновлении
             принимает его за поле поиска и пересоздаёт поле, из-за чего пропадает фокус. --}}
        <span style="display:contents">
            <select class="input" wire:model.live="status">
                <option value="pending">Ожидают проверки</option>
                <option value="changes">Правки профиля ({{ $changesCount }})</option>
                <option value="draft">Заполняют профиль</option>
                <option value="approved">Подтверждённые</option>
                <option value="rejected">Отклонённые</option>
                <option value="blocked">Заблокированные</option>
                <option value="all">Все</option>
            </select>
        </span>
        <input class="input" type="search" placeholder="Название, ИНН или почта" wire:key="companies-search" wire:model.live.debounce.400ms="search" autocomplete="off">
    </div>

    @if($companies->count())
    <div class="table-wrap"><table class="tbl-click">
        <thead><tr><th>Компания</th><th>Тип / сфера</th><th>Пользователь</th><th>Регистрация</th><th>Вакансий</th><th>Статус</th></tr></thead>
        <tbody>
        @foreach($companies as $c)
            <tr wire:key="r{{ $c->id }}" wire:click="openRow('{{ $c->id }}')">
                <td><b>{{ $c->name }}</b><span class="sub">ИНН {{ $c->inn }}</span></td>
                <td>{{ $c->typeLabel() }}<span class="sub">{{ $c->industryLabel() }}</span></td>
                <td>{{ $c->user?->email }}<span class="sub">{{ $c->user?->hasVerifiedEmail() ? 'email подтверждён' : 'email не подтверждён' }}</span></td>
                <td>{{ $c->created_at->format('d.m.Y H:i') }}</td>
                <td>{{ $c->vacancies_count }}</td>
                <td><span class="badge {{ $c->badgeClass() }}">{{ $c->statusLabel() }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @else
        <div class="card" style="text-align:center"><p class="muted">Ничего не найдено.</p></div>
    @endif
    @foreach($companies->getCollection()->where('id', $openId) as $c)
        <x-admin-modal :title="$c->name" :users="['Логи '.($c->user?->name ?: 'пользователя') => $c->user_id]">
        <div class="card" wire:key="c{{ $c->id }}" @if($reasonId !== $c->id && (! $c->logo_path || $c->logo_pending)) wire:poll.8s @endif>
            <div class="between">
                <h3>{{ $c->name }}</h3>
                <span class="badge {{ $c->badgeClass() }}">{{ $c->statusLabel() }}</span>
            </div>
            <dl class="kv">
                <dt>Логотип</dt><dd>@if($c->logoPreviewUrl())<img src="{{ $c->logoPreviewUrl() }}" alt="Логотип {{ $c->name }}" style="max-width:140px;max-height:140px;border-radius:8px;border:1px solid var(--line,#ddd);background:#fff;padding:4px">@if($c->logo_pending) <span class="badge badge-warn">на проверке</span>@endif @else<span class="muted">не загружен</span>@endif</dd>
                <dt>Тип / сфера</dt><dd>{{ $c->typeLabel() }} · {{ $c->industryLabel() }}</dd>
                @if($c->city || $c->address)<dt>Адрес</dt><dd>{{ collect([$c->city, $c->address])->filter()->implode(', ') }}</dd>@endif
                @if($c->founded_year)<dt>Основана</dt><dd>{{ $c->founded_year }} г.</dd>@endif
                <dt>ИНН</dt><dd>{{ $c->inn }}
                    · <a href="https://egrul.nalog.ru/" target="_blank" rel="noopener">ЕГРЮЛ/ЕГРИП</a>
                    · <a href="https://www.rusprofile.ru/search?query={{ $c->inn }}" target="_blank" rel="noopener">Rusprofile</a></dd>
                <dt>Пользователь</dt><dd>{{ $c->user?->name }} · {{ $c->user?->email }}
                    @if($c->user?->hasVerifiedEmail())<span class="badge badge-ok">email подтверждён</span>@else<span class="badge badge-warn">email не подтверждён</span>@endif</dd>
                @php($match = $c->emailMatchesWebsite())
                @if($c->emailIsPublic())<dt>Домен почты</dt><dd><span class="badge badge-warn">почта общего пользования</span> <span class="muted small">не подтверждает компанию@if($c->website), даже при совпадении с сайтом ({{ $c->website }})@endif</span></dd>
                @elseif($match !== null)<dt>Домен почты</dt><dd>@if($match)<span class="badge badge-ok">совпадает с сайтом</span>@else<span class="badge badge-warn">не совпадает с доменом сайта</span> <span class="muted small">({{ $c->website }})</span>@endif</dd>@endif
                <dt>Регистрация</dt><dd>{{ $c->created_at->format('d.m.Y H:i') }} · вакансий: {{ $c->vacancies_count }}</dd>
                <dt>Тариф</dt><dd>
                    @if($subs[$c->id] ?? null)<span class="badge badge-ok">подписка «{{ $subs[$c->id]->plan->name }}»</span> до {{ $subs[$c->id]->current_period_end->format('d.m.Y') }}@if($subs[$c->id]->status === 'canceled') <span class="muted small">(отменена, действует до конца периода)</span>@endif
                    @else<span class="muted">нет подписки</span>@endif
                    · пакетов публикаций: {{ max(0, $c->availableCredits() - ($freeNow[$c->id] ?? 0)) }}</dd>
                <dt>Бесплатные</dt><dd>
                    @if((int) $c->free_total > 0)начислено {{ (int) $c->free_total }}, использовано {{ (int) $c->free_used }}@else<span class="badge badge-warn">не начислялись</span>@endif
                    · сейчас доступно: <b>{{ $freeNow[$c->id] ?? 0 }}</b>
                    @if($c->free_refill_month)<span class="muted small">· проверка месяца: {{ $c->free_refill_month }}</span>@endif</dd>
                @if($c->phone)<dt>Телефон</dt><dd>{{ $c->phone }}</dd>@endif
                @if($c->contact_email)<dt>Контактный email</dt><dd>{{ $c->contact_email }}</dd>@endif
                <dt>Описание</dt><dd>@if(trim((string) $c->description) !== '')<div style="white-space:pre-line;max-width:760px">{{ $c->description }}</div>@else<span class="muted">не заполнено</span>@endif</dd>
                @if($c->website)<dt>Сайт</dt><dd><a href="{{ $c->website }}" target="_blank" rel="nofollow noopener">{{ $c->website }}</a></dd>@endif
                @if($c->verification_note)<dt>{{ $c->verification_status === 'blocked' ? 'Причина блокировки' : 'Причина' }}</dt><dd>{{ $c->verification_note }}</dd>@endif
            </dl>

            @php($pc = \App\Models\CompanyProfileChange::where('company_id', $c->id)->whereNull('reviewed_at')->latest('id')->first())
            @if($pc && $pc->changes)
                <div class="df-card" style="margin:16px 0;padding:14px 16px;border:1px solid var(--border);border-radius:5px">
                    <div class="between">
                        <h4 style="margin:0">Правки профиля от {{ $pc->updated_at->format('d.m.Y H:i') }}</h4>
                        @if($reasonId !== $c->id)
                            <span class="actions">
                                <button type="button" class="btn btn-primary btn-sm" wire:click="acceptAllChanges('{{ $pc->id }}')">Принять все</button>
                                <button type="button" class="btn btn-outline btn-sm" wire:click="startRevertChange('{{ $pc->id }}')">Откатить все</button>
                            </span>
                        @endif
                    </div>
                    <p class="muted small" style="margin:4px 0 10px">Новые значения уже показываются на сайте. Слева было, справа стало. Принимать и откатывать можно по отдельности.</p>
                    @foreach(\App\Livewire\Admin\Companies::CHANGE_GROUPS as $group => $fields)
                        @php($inGroup = collect($fields)->filter(fn ($f) => isset($pc->changes[$f])))
                        @if($inGroup->isNotEmpty())
                            <div style="font-weight:600;margin:10px 0 4px">{{ $group }}</div>
                            @foreach($inGroup as $f)
                                @php($ch = $pc->changes[$f])
                                @php($__d = \App\Support\TextDiff::sides((string) ($ch['old'] ?? ''), (string) ($ch['new'] ?? '')))
                                <div class="df-field">
                                    <div class="df-label">{{ \App\Models\CompanyProfileChange::LABELS[$f] ?? $f }}</div>
                                    <div class="df-cols">
                                        <div class="df-col df-old"><span class="df-tag">Было</span>@if(trim((string) ($ch['old'] ?? '')) === '')<span class="muted">— пусто —</span>@else{!! $__d[0] !!}@endif</div>
                                        <div class="df-col df-new"><span class="df-tag">Стало</span>@if(trim((string) ($ch['new'] ?? '')) === '')<span class="muted">— пусто —</span>@else{!! $__d[1] !!}@endif</div>
                                    </div>
                                    @if($reasonId !== $c->id)
                                        <div class="actions" style="margin-top:6px">
                                            <button type="button" class="btn btn-ghost btn-sm" wire:click="acceptField('{{ $pc->id }}', '{{ $f }}')">Принять</button>
                                            <button type="button" class="btn btn-ghost btn-sm" wire:click="startRevertChange('{{ $pc->id }}', '{{ $f }}')">Откатить</button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    @endforeach
                </div>
            @endif

            @if($usage)
                <h4 style="margin:16px 0 6px">Публикации и платежи</h4>
                <p class="small" style="margin-bottom:8px">
                    Куплено публикаций: <b>{{ $usage['paidTotal'] }}</b> · использовано: <b>{{ $usage['paidUsed'] }}</b> · осталось: <b>{{ max(0, $usage['paidTotal'] - $usage['paidUsed']) }}</b>
                    <span class="muted">· бесплатных: начислено {{ $usage['freeTotal'] }}, использовано {{ $usage['freeUsed'] }}</span><br>
                    Оплачено: <b>{{ \App\Support\Money::format($usage['spent']) }}</b> · возвращено: <b>{{ \App\Support\Money::format($usage['refunded']) }}</b>
                </p>
                @if($usage['payments']->count())
                <div class="table-wrap"><table>
                    <thead><tr><th>Платёж</th><th>Что куплено</th><th>Публикаций</th><th>Сумма</th><th></th></tr></thead>
                    <tbody>
                    @foreach($usage['payments'] as $pay)
                        @php($cr = $usage['byPayment'][$pay->id] ?? null)
                        @php($pk = $usage['packs'][$pay->id] ?? null)
                        <tr wire:key="pay{{ $pay->id }}">
                            <td>№{{ $pay->number ?? $pay->id }}<span class="sub">{{ $pay->paid_at->format('d.m.Y H:i') }}</span></td>
                            <td>{{ \App\Models\Payment::PURPOSES[$pay->purpose] ?? $pay->purpose }}<span class="sub">{{ \App\Models\Payment::STATUSES[$pay->status] ?? $pay->status }}</span></td>
                            <td>@if($cr)куплено {{ (int) $cr->total }}, использовано {{ (int) $cr->used }}@if($pk)<span class="sub">не использовано {{ $pk['unused_units'] }}, в резерве {{ $pk['reserved_units'] }}</span>@endif @else<span class="muted">—</span>@endif</td>
                            <td>{{ \App\Support\Money::format($pay->amount_kopecks) }}@if($pay->refunded_kopecks)<span class="sub">возвращено {{ \App\Support\Money::format($pay->refunded_kopecks) }}</span>@endif</td>
                            <td>@if($pay->refundable() > 0)<button type="button" class="btn btn-ghost btn-sm" wire:click="startRefund('{{ $pay->id }}')">Вернуть</button>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                @else
                    <p class="muted small">Платных операций нет.</p>
                @endif

                @if($refundPayment && $refundPayment->company_id === $c->id)
                    <div class="card" style="margin-top:12px" wire:key="refund{{ $refundPayment->id }}">
                        <h4 style="margin-bottom:6px">Возврат по платежу №{{ $refundPayment->number ?? $refundPayment->id }}</h4>
                        <p class="muted small">Оплачено {{ \App\Support\Money::format($refundPayment->amount_kopecks) }}, возвращено {{ \App\Support\Money::format($refundPayment->refunded_kopecks) }}, доступно <b>{{ \App\Support\Money::format($refundPayment->refundable()) }}</b>.</p>
                        <div class="row">
                            <label class="check"><input type="radio" wire:model.live="refundType" value="full"> <span>Вся сумма</span></label>
                            <label class="check"><input type="radio" wire:model.live="refundType" value="partial"> <span>Часть</span></label>
                        </div>
                        @if($refundType === 'partial')<x-input label="Сумма, ₽" name="refundAmount" wire:model="refundAmount" />@endif
                        @error('refundAmount')<p class="field-error">{{ $message }}</p>@enderror
                        <label class="check"><input type="checkbox" wire:model="refundRevoke"> <span>Отозвать неиспользованное (публикации, подписку, приоритет)</span></label>
                        <x-textarea req label="Причина (увидит компания)" name="refundReason" wire:model="refundReason" style="min-height:70px" />
                        <div class="actions">
                            <button type="button" class="btn btn-danger btn-sm" wire:click="submitRefund" data-confirm="Оформить возврат?">Вернуть деньги</button>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelRefund">Отмена</button>
                        </div>
                    </div>
                @endif
            @endif

            @if($reasonId === $c->id)
                <div style="margin-top:14px">
                    <x-textarea req :label="match($reasonMode) { 'block' => 'Причина блокировки (увидит компания)', 'logo' => 'Причина удаления логотипа (увидит компания)', 'revert' => 'Причина отката правок (увидит компания)', default => 'Причина отказа (увидит компания)' }" name="note" wire:model="note" style="min-height:90px" />
                    @if($reasonMode === 'block')
                        <p class="muted small">Компания получит уведомление о блокировке с этой причиной. Её опубликованные вакансии будут поставлены на паузу, срок их публикации остановится до снятия блокировки.</p>
                    @endif
                    <div class="actions">
                        <button type="button" class="btn btn-danger btn-sm" wire:click="submitReason">{{ match($reasonMode) { 'block' => 'Заблокировать', 'logo' => 'Удалить логотип', 'revert' => 'Откатить', default => 'Отклонить' } }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelReason">Отмена</button>
                    </div>
                </div>
            @else
                <div class="actions" style="margin-top:14px">
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="write('{{ $c->id }}')">Написать</button>
                    @if($c->verification_status === 'approved')<button type="button" class="btn btn-ghost btn-sm" wire:click="grantFree('{{ $c->id }}')" data-confirm="Начислить 1 бесплатную публикацию?">Начислить бесплатную вакансию</button>@endif
                    @if($c->logo_pending)<button type="button" class="btn btn-primary btn-sm" wire:click="approveLogo('{{ $c->id }}')">Принять логотип</button><button type="button" class="btn btn-danger btn-sm" wire:click="startRemoveLogo('{{ $c->id }}')">Отклонить логотип</button>@elseif($c->logo_path)<button type="button" class="btn btn-ghost btn-sm" wire:click="startRemoveLogo('{{ $c->id }}')">Убрать логотип</button>@endif
                    @if(in_array($c->verification_status, ['pending', 'draft'], true))
                        <button type="button" class="btn btn-primary btn-sm" wire:click="approve('{{ $c->id }}')">Подтвердить</button>
                        <button type="button" class="btn btn-danger btn-sm" wire:click="startReject('{{ $c->id }}')">Отклонить</button>
                    @elseif($c->verification_status === 'rejected')
                        <button type="button" class="btn btn-primary btn-sm" wire:click="approve('{{ $c->id }}')">Подтвердить</button>
                    @elseif($c->verification_status === 'approved')
                        <button type="button" class="btn btn-danger btn-sm" wire:click="startBlock('{{ $c->id }}')">Заблокировать</button>
                    @elseif($c->verification_status === 'blocked')
                        <button type="button" class="btn btn-primary btn-sm" wire:click="unblock('{{ $c->id }}')" data-confirm="Снять блокировку? Приостановленные вакансии возобновятся с оставшимся сроком.">Разблокировать</button>
                    @endif
                </div>
            @endif
        </div>
        </x-admin-modal>
    @endforeach

    {{ $companies->links() }}
</div>
