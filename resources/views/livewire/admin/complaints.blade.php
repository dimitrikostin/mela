<div>
    @include('admin._nav', ['active' => 'complaints'])
    <h1>Жалобы</h1>
    @include('partials.flash')

    <div class="row" style="margin-bottom:18px">
        <select class="input" wire:model.live="status">
            <option value="new">Новые</option>
            <option value="resolved">Закрытые</option>
            <option value="all">Все</option>
        </select>
    </div>

    @if($complaints->count())
    <div class="table-wrap"><table class="tbl-click">
        <thead><tr><th>Причина</th><th>От кого</th><th>На кого</th><th>Дата</th><th>Статус</th></tr></thead>
        <tbody>
        @foreach($complaints as $c)
            <tr wire:key="r{{ $c->id }}" wire:click="openRow('{{ $c->id }}')">
                <td><b>{{ \App\Models\Complaint::REASONS[$c->reason] ?? $c->reason }}</b></td>
                <td>{{ $c->reporter?->name }}<span class="sub">{{ $c->reporter?->email }}</span></td>
                <td>{{ $c->against?->name }}<span class="sub">{{ $c->against?->email }}</span></td>
                <td>{{ $c->created_at->format('d.m.Y H:i') }}</td>
                <td><span class="badge {{ $c->status === 'new' ? 'badge-warn' : 'badge-ok' }}">{{ $c->status === 'new' ? 'Новая' : 'Закрыта' }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @else
        <div class="card" style="text-align:center"><p class="muted">Жалоб нет.</p></div>
    @endif
    @foreach($complaints->getCollection()->where('id', $openId) as $c)
        <x-admin-modal :title="\App\Models\Complaint::REASONS[$c->reason] ?? $c->reason" :users="['Логи: кто пожаловался ('.$c->reporter?->name.')' => $c->reporter_id, 'Логи: на кого ('.$c->against?->name.')' => $c->against_user_id]">
        <div class="card" wire:key="cp{{ $c->id }}">
            <div class="between">
                <h3>{{ \App\Models\Complaint::REASONS[$c->reason] ?? $c->reason }}</h3>
                <span class="badge {{ $c->status === 'new' ? 'badge-warn' : 'badge-ok' }}">{{ $c->status === 'new' ? 'Новая' : 'Закрыта' }}</span>
            </div>
            <dl class="kv">
                <dt>От кого</dt><dd>{{ $c->reporter?->name }} · {{ $c->reporter?->email }} <span class="muted small">({{ $c->reporter?->role }})</span></dd>
                <dt>На кого</dt><dd>{{ $c->against?->name }} · {{ $c->against?->email }} <span class="muted small">({{ $c->against?->role }})</span>
                    @if($c->against?->isExecutor() && $c->against->executorProfile)· <a href="{{ \App\Support\LegacyRoute::url('admin.executors', ['search' => $c->against->email, 'status' => 'all']) }}">профиль исполнителя</a>@endif</dd>
                <dt>Дата</dt><dd>{{ $c->created_at->format('d.m.Y H:i') }}</dd>
                @if($c->comment)<dt>Комментарий</dt><dd style="white-space:pre-line">{{ $c->comment }}</dd>@endif
                @if($c->admin_note)<dt>Решение</dt><dd>{{ $c->admin_note }} <span class="muted small">· {{ $c->resolved_at?->format('d.m.Y H:i') }}</span></dd>@endif
            </dl>

            <div class="actions">
                @if($c->status === 'new' && $noteId !== $c->id)<button type="button" class="btn btn-primary btn-sm" wire:click="startResolve('{{ $c->id }}')">Закрыть жалобу</button>@endif
            </div>

            @if($noteId === $c->id)
                <div style="margin-top:14px">
                    <x-textarea req label="Решение (что сделано)" name="note" wire:model="note" style="min-height:80px" hint="Например: предупредили пользователя / заблокировали профиль / нарушений нет" />
                    <div class="actions">
                        <button type="button" class="btn btn-primary btn-sm" wire:click="resolve">Закрыть</button>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelResolve">Отмена</button>
                    </div>
                </div>
            @endif

            @if(true)
                <div class="chat" style="margin-top:16px;height:auto;max-height:480px">
                    @forelse($messages as $m)
                        @if($m->isSystem())
                            <div class="muted small" style="align-self:center">{{ $m->body }} · {{ $m->created_at->format('d.m.Y H:i') }}</div>
                        @else
                            @php $fromCustomer = $m->sender_id === $c->conversation->customer_id; @endphp
                            <div class="msg {{ $fromCustomer ? '' : 'mine' }}">
                                <div class="msg-who">{{ $fromCustomer ? 'Заказчик: '.$c->conversation->customer->name : 'Исполнитель: '.$c->conversation->executorProfile->display_name }}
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
            @endif
        </div>
        </x-admin-modal>
    @endforeach

    {{ $complaints->links() }}
    @include('partials.photo-viewer')
</div>
