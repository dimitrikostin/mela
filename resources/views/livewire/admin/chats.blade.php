<div>
    @include('admin._nav', ['active' => 'chats'])
    <h1>Переписки пользователей</h1>
    <p class="muted small">Найдите беседу по имени или почте любого из собеседников. Содержание открывается только после подтверждения; каждый доступ записывается в журнал доступа (кто, какую беседу и когда).</p>

    <input class="input" type="search" style="max-width:420px;margin-bottom:16px" placeholder="Имя или почта заказчика или исполнителя" wire:key="search-chats" wire:model.live.debounce.400ms="search">

    @if($conversations->count())
        <div class="table-wrap"><table class="tbl-click">
            <thead><tr><th>Заказчик</th><th>Исполнитель</th><th>Сообщений</th><th>Последнее</th></tr></thead>
            <tbody>
            @foreach($conversations as $c)
                <tr wire:key="c{{ $c->id }}" wire:click="ask('{{ $c->id }}')">
                    <td>{{ $c->customer?->name }}<span class="sub">{{ $c->customer?->email }}</span></td>
                    <td>{{ $c->executorProfile?->display_name }}<span class="sub">{{ $c->executorUser?->email }}</span></td>
                    <td>{{ $c->messages_count }}</td>
                    <td>{{ $c->last_message_at?->format('d.m.Y H:i') ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $conversations->links() }}
    @else
        <div class="card" style="text-align:center"><p class="muted">Бесед не найдено.</p></div>
    @endif

    @if($confirming)
        <x-admin-modal title="Доступ к личной переписке" wire:key="cm">
            <p>Вы собираетесь открыть переписку между <b>{{ $confirming->customer?->name }}</b> ({{ $confirming->customer?->email }}) и <b>{{ $confirming->executorProfile?->display_name }}</b>.</p>
            <p class="small muted">Переписка личная. Открывать её можно только для разбора жалобы, спора или нарушения. Запрос будет записан в журнал доступа вместе с вашим именем и временем.</p>
            <x-input label="Причина (необязательно)" name="reason" wire:model="reason" hint="Например: жалоба, спор по заказу" />
            <div class="actions" style="margin-top:14px">
                <button type="button" class="btn btn-primary" wire:click="confirm">Да, открыть переписку</button>
                <button type="button" class="btn btn-ghost" wire:click="cancel">Отмена</button>
            </div>
        </x-admin-modal>
    @elseif($viewing)
        <x-admin-modal :title="'Переписка: '.$viewing->customer?->name.' и '.$viewing->executorProfile?->display_name" :users="['Логи '.$viewing->customer?->name => $viewing->customer_id, 'Логи '.$viewing->executorProfile?->display_name => $viewing->executor_user_id]" wire:key="cv">
            <div class="chat" style="height:auto;max-height:60vh">
                @forelse($messages as $m)
                    @if($m->isSystem())
                        <div class="muted small" style="align-self:center">{{ $m->body }} · {{ $m->created_at->format('d.m.Y H:i') }}</div>
                    @else
                        @php $fromCustomer = $m->sender_id === $viewing->customer_id; @endphp
                        <div class="msg {{ $fromCustomer ? '' : 'mine' }}">
                            <div class="msg-who">{{ $fromCustomer ? 'Заказчик: '.$viewing->customer?->name : 'Исполнитель: '.$viewing->executorProfile?->display_name }}
                                @if($m->customer_status === 'suspended' || $m->executor_status === 'suspended')<span class="badge badge-warn">удалено у стороны</span>@endif</div>
                            @if($m->image_path)<img class="msg-img chat-zoom" src="{{ route('me.chats.image', $m) }}" data-src="{{ route('me.chats.image', $m) }}" alt="Фото" loading="lazy" tabindex="0" role="button" title="Нажмите, чтобы увеличить">@endif
                            {!! nl2br(e($m->body)) !!}
                            <time>{{ $m->created_at->format('d.m.Y H:i') }}</time>
                        </div>
                    @endif
                @empty
                    <p class="muted">Сообщений нет.</p>
                @endforelse
            </div>
            <div class="actions" style="margin-top:12px"><button type="button" class="btn btn-ghost" wire:click="cancel">Закрыть</button></div>
        </x-admin-modal>
    @endif
</div>
