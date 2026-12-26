<div wire:poll.30s>
    @include('admin._nav', ['active' => 'profile-changes'])
    <div class="between" style="margin-bottom:20px">
        <h1 style="margin:0">Правки профилей компаний</h1>
        @if($newCount)<button type="button" class="btn btn-ghost btn-sm" wire:click="markAllReviewed" data-confirm="Отметить все правки просмотренными?">Отметить все просмотренными</button>@endif
    </div>
    @include('partials.flash')

    <select class="input" style="max-width:260px;margin-bottom:22px" wire:model.live="filter">
        <option value="new">Только новые ({{ $newCount }})</option>
        <option value="all">Все</option>
    </select>

    @if($items->count())
    <div class="table-wrap"><table class="tbl-click">
        <thead><tr><th>Компания</th><th>Изменено полей</th><th>Изменено</th><th>Статус</th></tr></thead>
        <tbody>
        @foreach($items as $item)
            <tr wire:key="r{{ $item->id }}" wire:click="openRow('{{ $item->id }}')">
                <td><b>{{ $item->company->name }}</b><span class="sub">{{ $item->company->typeLabel() }} · ИНН {{ $item->company->inn }}</span></td>
                <td>{{ collect($item->changes)->keys()->map(fn ($f) => \App\Models\CompanyProfileChange::LABELS[$f] ?? $f)->implode(', ') }}</td>
                <td>{{ $item->updated_at->format('d.m.Y H:i') }}</td>
                <td>@if($item->reviewed_at)<span class="badge badge-muted">просмотрено {{ $item->reviewed_at->format('d.m.Y') }}</span>@else<span class="badge badge-warn">новое</span>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @else
        <div class="card" style="text-align:center;padding:48px 32px"><p class="muted" style="margin:0">Новых правок нет.</p></div>
    @endif
    @foreach($items->getCollection()->where('id', $openId) as $item)
        <x-admin-modal :title="$item->company->name" :users="['Логи '.($item->company->user?->name ?: $item->company->name) => $item->company->user_id]">
        <div class="card" wire:key="pc{{ $item->id }}">
            <div class="between">
                <div>
                    <h3 style="margin-bottom:2px">{{ $item->company->name }}</h3>
                    <span class="muted small">{{ $item->company->typeLabel() }} · ИНН {{ $item->company->inn }} · изменено {{ $item->updated_at->format('d.m.Y H:i') }}</span>
                </div>
                @if($item->reviewed_at)
                    <span class="badge badge-muted">просмотрено {{ $item->reviewed_at->format('d.m.Y') }}</span>
                @else
                    <span class="badge badge-warn">новое</span>
                @endif
            </div>

            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th style="width:170px">Поле</th><th>Было</th><th>Стало</th></tr></thead>
                    <tbody>
                    @foreach($item->changes as $field => $c)
                        <tr>
                            <td>{{ \App\Models\CompanyProfileChange::LABELS[$field] ?? $field }}</td>
                            <td class="diff-old">{{ ($c['old'] ?? '') !== '' && ($c['old'] ?? null) !== null ? $c['old'] : '—' }}</td>
                            <td class="diff-new">{{ ($c['new'] ?? '') !== '' && ($c['new'] ?? null) !== null ? $c['new'] : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if($revertId === $item->id)
                <div style="margin-top:16px">
                    <x-textarea req label="Причина отката (увидит компания)" name="note" wire:model="note" style="min-height:90px" />
                    <p class="muted small">Вернутся прежние значения изменённых полей. Вакансии компании продолжат показываться.</p>
                    <div class="actions">
                        <button type="button" class="btn btn-danger btn-sm" wire:click="revert">Откатить правки</button>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelRevert">Отмена</button>
                    </div>
                </div>
            @elseif($blockId === $item->company_id)
                <div style="margin-top:16px">
                    <x-textarea req label="Причина блокировки (увидит компания)" name="note" wire:model="note" style="min-height:90px" />
                    <p class="muted small">Компания получит уведомление о блокировке с этой причиной. Её опубликованные вакансии будут поставлены на паузу, срок их публикации остановится.</p>
                    <div class="actions">
                        <button type="button" class="btn btn-danger btn-sm" wire:click="block">Заблокировать компанию</button>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelBlock">Отмена</button>
                    </div>
                </div>
            @else
                <div class="actions" style="margin-top:16px">
                    @unless($item->reviewed_at)
                        <button type="button" class="btn btn-primary btn-sm" wire:click="markReviewed('{{ $item->id }}')">Отметить просмотренным</button>
                        <button type="button" class="btn btn-outline btn-sm" wire:click="startRevert('{{ $item->id }}')">Откатить правки</button>
                    @endunless
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.companies', ['status' => 'changes', 'search' => $item->company->inn]) }}">Открыть компанию (принять/откатить)</a>
                    @if($item->company->verification_status === 'approved')
                        <button type="button" class="btn btn-danger btn-sm" wire:click="startBlock('{{ $item->company_id }}')">Заблокировать компанию</button>
                    @elseif($item->company->verification_status === 'blocked')
                        <span class="badge badge-danger">Компания заблокирована</span>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="unblock('{{ $item->company_id }}')" data-confirm="Снять блокировку?">Разблокировать</button>
                    @endif
                </div>
            @endif
        </div>
        </x-admin-modal>
    @endforeach

    {{ $items->links() }}
</div>
