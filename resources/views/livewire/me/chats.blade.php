<div wire:poll.15s="pollTick">
    @include('me._nav', ['active' => 'chats'])
    <h1>Сообщения</h1>
    @include('partials.flash')

    <div class="support-layout">
        <div class="card" style="padding:12px">
            @forelse($list as $c)
                <button type="button" class="thread {{ $conv?->id === $c->id ? 'on' : '' }}" wire:click="open('{{ $c->id }}')" wire:key="c{{ $c->id }}">
                    <div class="between">
                        <b>{{ $c->title }}</b>
                        @if($c->unread)<span class="badge badge-ok">{{ $c->unread }}</span>@endif
                    </div>
                    <div class="thread-last muted small">{{ $c->last ? \Illuminate\Support\Str::limit($c->last, 60) : 'Сообщений пока нет' }}</div>
                    @if($c->last_message_at)<div class="muted small">{{ $c->last_message_at->format('d.m.Y H:i') }}</div>@endif
                </button>
            @empty
                <p class="muted" style="padding:12px">
                    Переписок пока нет.
                    @if(auth()->user()->isCustomer())<a href="{{ \App\Support\LegacyRoute::url('services.index') }}">Найти исполнителя</a>, открыть его услугу и нажать «Написать».@else Заказчики будут писать вам со страниц ваших услуг.@endif
                </p>
            @endforelse
        </div>

        <div>
            @if($conv)
                <div class="card">
                    <div class="between" style="align-items:flex-start;margin-bottom:12px">
                        <div>
                            <h3 style="margin:0">{{ $title }}</h3>
                            @if($side === 'customer' && $conv->service)
                                <div class="muted small">Услуга: <a href="{{ \App\Support\LegacyRoute::url('services.show', $conv->service->slug) }}">{{ $conv->service->title }}</a></div>
                            @elseif($side === 'executor' && $conv->service)
                                <div class="muted small">Обращение по услуге «{{ $conv->service->title }}»</div>
                            @endif
                        </div>
                        <div class="actions">
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="openComplaint">Пожаловаться</button>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="deleteChat" data-confirm="Удалить переписку у вас? У собеседника она останется. Если он напишет снова, беседа вернётся, но старые сообщения у вас не восстановятся.">Удалить переписку</button>
                        </div>
                    </div>

                    @if($complaintOpen)
                        <div class="alert alert-warn" style="margin-bottom:14px">
                            <b>Пожаловаться на собеседника</b>
                            <p class="small" style="margin:6px 0 10px">Администратор увидит эту переписку целиком, чтобы разобраться. Остальным она недоступна.</p>
                            <x-select req label="Причина" name="complaintReason" wire:model="complaintReason">
                                <option value="">Выберите…</option>
                                @foreach(\App\Models\Complaint::REASONS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </x-select>
                            @error('complaintReason')<p class="err">{{ $message }}</p>@enderror
                            <x-textarea label="Что произошло (необязательно)" name="complaintComment" wire:model="complaintComment" style="min-height:80px" />
                            <div class="actions">
                                <button type="button" class="btn btn-danger btn-sm" wire:click="submitComplaint">Отправить жалобу</button>
                                <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelComplaint">Отмена</button>
                            </div>
                        </div>
                    @endif

                    @if($side === 'customer')
                        @if($phone)
                            <div class="alert alert-ok small">Исполнитель показал телефон: <b>{{ $phone }}</b></div>
                        @else
                            <div class="alert alert-info small">Телефон скрыт. Исполнитель сам решает, показывать ли его вам.</div>
                        @endif
                    @else
                        <div class="alert {{ $conv->contacts_shown_at ? 'alert-ok' : 'alert-info' }} small between">
                            <span>
                                @if($conv->contacts_shown_at)Заказчик видит ваш телефон.@else Ваш телефон скрыт от заказчика.@endif
                            </span>
                            @if($conv->contacts_shown_at)
                                <button type="button" class="btn btn-ghost btn-sm" wire:click="hideContacts">Скрыть контакты</button>
                            @else
                                <button type="button" class="btn btn-outline btn-sm" wire:click="showContacts" data-confirm="Заказчик увидит ваш номер телефона. Показать?">Показать контакты</button>
                            @endif
                        </div>
                    @endif

                    @if($orders->isNotEmpty())
                        @foreach($orders as $o)
                            @php [$ol, $oc] = $o->stateLabel(); @endphp
                            <div class="alert alert-info small between" wire:key="co{{ $o->id }}">
                                <span>Заказ «{{ $o->title }}» · {{ $o->priceLabel() }} · <span class="badge {{ $oc }}">{{ $ol }}</span></span>
                                <a href="{{ \App\Support\LegacyRoute::url('me.orders') }}">Заказы</a>
                            </div>
                        @endforeach
                    @endif

                    @if($side === 'customer' && $conv->executorProfile->status === 'approved')
                        @if($orderOpen)
                            <div class="alert alert-info" style="margin-bottom:14px">
                                <b>Оформить заказ</b>
                                <p class="small" style="margin:6px 0 10px">Исполнитель получит предложение и сможет принять его. После выполнения вы подтвердите результат, и по заказу можно будет оставить отзыв.</p>
                                <x-input req label="Что нужно сделать" name="orderTitle" wire:model="orderTitle" />
                                <x-input label="Договорённая цена, ₽ (необязательно)" name="orderPrice" wire:model="orderPrice" inputmode="decimal" />
                                <div class="actions">
                                    <button type="button" class="btn btn-primary btn-sm" wire:click="createOrder">Предложить заказ</button>
                                    <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelOrder">Отмена</button>
                                </div>
                            </div>
                        @else
                            <div style="margin-bottom:12px"><button type="button" class="btn btn-outline btn-sm" wire:click="openOrder">Оформить заказ</button></div>
                        @endif
                    @endif

                    @if($conv->partyGone())
                        <div class="alert alert-warn small">Собеседник удалил аккаунт. Переписка доступна только для чтения.</div>
                    @elseif($conv->executorProfile->status !== 'approved')
                        <div class="alert alert-warn small">Переписка недоступна: профиль исполнителя сейчас не активен.</div>
                    @endif

                    <div class="chat" x-data x-init="setTimeout(() => $el.scrollTop = $el.scrollHeight, 50)"
                         x-on:chat-sent.window="setTimeout(() => $el.scrollTop = $el.scrollHeight, 120)">
                        @forelse($messages as $m)
                            @if($m->isSystem())
                                <div class="muted small" style="align-self:center;text-align:center" wire:key="m{{ $m->id }}">{{ $m->body }} · {{ $m->created_at->format('d.m.Y H:i') }}</div>
                            @else
                                <div class="msg {{ $m->sender_id === auth()->id() ? 'mine' : '' }}" wire:key="m{{ $m->id }}">
                                    <div class="msg-who">{{ $m->sender_id === auth()->id() ? 'Вы' : $title }}</div>
                                    @if($m->image_path)
                                        <img class="msg-img chat-zoom" src="{{ route('me.chats.image', $m) }}" data-src="{{ route('me.chats.image', $m) }}" alt="Фото в сообщении" loading="lazy" tabindex="0" role="button" title="Нажмите, чтобы увеличить">
                                    @endif
                                    {!! nl2br(e($m->body)) !!}
                                    @if($m->serviceRequest)
                                        <a class="msg-req" href="{{ $m->sender_id === auth()->id() ? \App\Support\LegacyRoute::url('me.requests.show', $m->serviceRequest) : \App\Support\LegacyRoute::url('requests.show', $m->serviceRequest) }}">
                                            <span class="muted small">Заявка заказчика</span>
                                            <b>{{ $m->serviceRequest->title }}</b>
                                            <span class="small">{{ $m->serviceRequest->budgetLabel() }} · открыть →</span>
                                        </a>
                                    @endif
                                    <time>{{ $m->created_at->format('d.m.Y H:i') }}</time>
                                </div>
                            @endif
                        @empty
                            <p class="muted" style="text-align:center;margin:auto">Сообщений пока нет. Напишите первое.</p>
                        @endforelse
                    </div>

                    <div class="alert alert-info small" style="margin:16px 0 0">
                        <b>Будьте осторожны.</b> Ссылки в сообщениях запрещены: не открывайте никакие ссылки от собеседника. Не называйте номера банковских карт, коды из СМС и пароли, не переводите предоплату вне сервиса. Если вас просят об этом, нажмите «Пожаловаться».
                    </div>

                    @if($conv->executor_locked_at && $side === 'executor')
                        <div class="alert alert-info small" style="margin:16px 0 0">Заказ завершён, переписка закрыта. Продолжить её сможет заказчик, если напишет вам сам.</div>
                    @elseif($conv->executorProfile->status === 'approved')
                        @if($conv->executor_locked_at)
                            <div class="muted small" style="margin-top:16px">Заказ завершён: исполнитель не может писать первым. Если у вас появится вопрос, отправьте сообщение, и переписка снова откроется.</div>
                        @endif
                        <form wire:submit="send" style="margin-top:16px">
                            <div class="field" style="margin-bottom:12px">
                                <textarea class="input" style="min-height:90px" wire:model="body" placeholder="Ваше сообщение" aria-label="Ваше сообщение" maxlength="2000"></textarea>
                                @error('body')<p class="err">{{ $message }}</p>@enderror
                                @if($linkBlocked)<p class="err">Уберите ссылки и адреса сайтов (в том числе вида «сайт.ру») и отправьте снова.</p>@endif
                            </div>
                            @if($side === 'customer' && $myRequests->isNotEmpty())
                                <div class="field" style="margin-bottom:12px">
                                    <label for="attach-req" class="small muted">Приложить мою заявку (исполнитель сможет открыть её из чата)</label>
                                    <select id="attach-req" class="input" wire:model="attachRequestId">
                                        <option value="">Не прикладывать</option>
                                        @foreach($myRequests as $mr)<option value="{{ $mr->id }}">{{ \Illuminate\Support\Str::limit($mr->title, 70) }}</option>@endforeach
                                    </select>
                                </div>
                            @elseif($side === 'customer')
                                <p class="muted small" style="margin:0 0 12px">Хотите, чтобы исполнитель увидел вашу задачу? <a href="{{ \App\Support\LegacyRoute::url('me.requests') }}">Создайте заявку</a>, и её можно будет приложить к сообщению.</p>
                            @endif
                            <div class="field" style="margin-bottom:12px">
                                <input x-data x-on:livewire-upload-start="$wire.clearUploadErrors()" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" aria-label="Фото">
                                <div wire:loading wire:target="image" class="muted small">Загружаю фото…</div>
                                @error('image')<p class="err">{{ $message }}</p>@enderror
                                <span class="muted small">Можно приложить одно фото (JPG, PNG, WebP, до {{ round(config('slonj.media.photo_max_kb') / 1024) }} МБ).</span>
                            </div>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Отправить</button>
                        </form>
                    @endif
                </div>
            @else
                <div class="card" style="text-align:center"><p class="muted">Выберите переписку слева.</p></div>
            @endif
        </div>
    </div>
    @include('partials.photo-viewer')
</div>
