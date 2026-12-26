<div>
    @include('admin._nav', ['active' => 'admins'])
    <div class="between" style="margin-bottom:16px">
        <h1 style="margin:0">Администраторы</h1>
        <button type="button" class="btn btn-primary btn-sm" wire:click="startCreate">Добавить администратора</button>
    </div>
    @include('partials.flash')
    <p class="muted small">Суперадминистратор видит и может всё; его нельзя понизить. Остальным администраторам вы отмечаете, какие разделы им доступны. Действия с администраторами записываются в журнал доступа.</p>

    <div class="table-wrap"><table class="tbl-click">
        <thead><tr><th>Имя</th><th>Почта</th><th>Роль</th><th>Доступные разделы</th></tr></thead>
        <tbody>
        @foreach($admins as $a)
            <tr wire:key="a{{ $a->id }}" @if(! $a->admin_super) wire:click="openRow('{{ $a->id }}')" @else style="cursor:default" @endif>
                <td><b>{{ $a->name }}</b></td>
                <td>{{ $a->email }}</td>
                <td>@if($a->admin_super)<span class="badge badge-ok">суперадмин</span>@else<span class="badge badge-muted">администратор</span>@endif</td>
                <td class="small">
                    @if($a->admin_super)
                        все разделы
                    @else
                        {{ collect((array) $a->admin_permissions)->reject(fn ($k) => str_starts_with($k, 'ro:'))->map(fn ($k) => isset($permList[$k]) ? $permList[$k].(in_array('ro:'.$k, (array) $a->admin_permissions, true) ? ' (чтение)' : '') : null)->filter()->implode(', ') ?: 'только обзор и уведомления' }}
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>

    @if($creating)
        <x-admin-modal title="Новый администратор">
            <x-input req label="Имя" name="name" wire:model="name" />
            <x-input req label="Почта" name="email" type="email" wire:model="email" hint="На этот адрес придёт письмо со ссылкой для установки пароля. Вход, как и у всех, подтверждается кодом из письма." />
            <p style="margin:14px 0 6px"><b>Что разрешено</b> <span class="muted small">· «только чтение»: раздел можно смотреть, но не менять и не одобрять</span></p>
            @foreach($permList as $key => $label)
                <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin:4px 0"><label class="check"><input type="checkbox" value="{{ $key }}" wire:model.live="perms"> <span>{{ $label }}</span></label>@if(in_array($key, $perms, true))<label class="check small muted"><input type="checkbox" value="{{ $key }}" wire:model="ro"> <span>только чтение</span></label>@endif</div>
            @endforeach
            <div class="actions" style="margin-top:16px">
                <button type="button" class="btn btn-primary" wire:click="create">Создать</button>
                <button type="button" class="btn btn-ghost" wire:click="cancelCreate">Отмена</button>
            </div>
        </x-admin-modal>
    @elseif($openId)
        @php $cur = $admins->firstWhere('id', $openId); @endphp
        @if($cur)
            <x-admin-modal :title="$cur->name">
                <p class="muted small">{{ $cur->email }}</p>
                <p style="margin:10px 0 6px"><b>Что разрешено</b></p>
                @foreach($permList as $key => $label)
                    <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin:4px 0"><label class="check"><input type="checkbox" value="{{ $key }}" wire:model.live="perms"> <span>{{ $label }}</span></label>@if(in_array($key, $perms, true))<label class="check small muted"><input type="checkbox" value="{{ $key }}" wire:model="ro"> <span>только чтение</span></label>@endif</div>
                @endforeach
                <div class="actions" style="margin-top:16px">
                    <button type="button" class="btn btn-primary" wire:click="savePerms">Сохранить</button>
                    <button type="button" class="btn btn-danger" wire:click="revoke" data-confirm="Снять с «{{ $cur->name }}» права администратора? Учётная запись останется, но доступа к админке не будет.">Снять права администратора</button>
                </div>
            </x-admin-modal>
        @endif
    @endif
</div>
