<div>
    @include('admin._nav', ['active' => 'ad-links'])
    <h1>Рекламные ссылки</h1>
    <p class="muted">Ссылка вида <b>{{ \App\Support\PublicUrl::to('/') }}?pid=КОД</b>: посетитель сразу попадает на сайт, а мы записываем переход, время и город. Код можно добавить к любой странице сайта, например <b>{{ \App\Support\PublicUrl::to('/vacancies') }}?pid=КОД</b>. Переходы ботов не считаются. Ваши собственные проверки считаются, лишнее можно убрать кнопкой «Сбросить статистику».</p>
    @include('partials.flash')

    <div class="card" style="max-width:820px;margin-bottom:16px">
        <h3 style="margin-top:0">Новая ссылка</h3>
        <form wire:submit="create">
            <div class="field"><label for="al-c">Кампания</label>
                <select id="al-c" class="input" wire:model="linkCampaign" style="max-width:360px">
                    <option value="">Без кампании</option>
                    @foreach($campaigns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-2">
                <div class="field"><label for="al-n">Название</label><input id="al-n" class="input" wire:model="name" maxlength="120" placeholder="Например: Telegram-канал, пост 12">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="al-t">Заметка (необязательно)</label><input id="al-t" class="input" wire:model="note" maxlength="255" placeholder="Площадка, цена, дата размещения">@error('note')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="field"><label for="al-p">Страница перехода</label>
                <input id="al-p" class="input" list="al-targets" wire:model="target" maxlength="250" placeholder="Пусто — главная. Например: /rabota/kovrov или /razmestit-uslugi">
                <small class="muted">Начните вводить адрес или название — появятся подсказки. Можно вставить полный адрес страницы этого сайта. Ссылки с pid ставьте только на внешних площадках, не внутри сайта.</small>
                @error('target')<p class="err">{{ $message }}</p>@enderror</div>
            <datalist id="al-targets">@foreach($targets as $path => $label)<option value="{{ $path }}">{{ $label }}</option>@endforeach</datalist>
            <button class="btn btn-primary" type="submit">Создать ссылку</button>
        </form>
    </div>

    <div class="card" style="max-width:820px;margin-bottom:16px">
        <h3 style="margin-top:0">Кампании</h3>
        <p class="muted small" style="margin-top:-6px">Группы ссылок, например «Telegram, декабрь» или «Подслушано, город». Удалить кампанию — ссылки останутся, но без кампании.</p>
        <form wire:submit="createCampaign" class="row" style="align-items:flex-end">
            <div class="field" style="flex:1;margin:0"><label for="al-cn">Новая кампания</label><input id="al-cn" class="input" wire:model="campaignName" maxlength="120" placeholder="Например: Telegram, декабрь">@error('campaignName')<p class="err">{{ $message }}</p>@enderror</div>
            <button class="btn btn-outline" type="submit">Создать кампанию</button>
        </form>
        @if($campaigns->isNotEmpty())
            <div class="adl-camps">
                @foreach($campaigns as $c)
                    <span class="badge">{{ $c->name }} · {{ $c->links_count }}
                        <button type="button" class="link-btn" title="Удалить кампанию" aria-label="Удалить кампанию {{ $c->name }}" wire:click="deleteCampaign('{{ $c->id }}')" data-confirm="Удалить кампанию «{{ $c->name }}»? Ссылки останутся без кампании.">×</button>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="row adl-filters" style="align-items:flex-end;margin-bottom:12px">
        <div class="field" style="margin:0"><label for="al-fp">Период</label>
            <select id="al-fp" class="input" wire:model.live="period"><option value="all">За всё время</option><option value="range">По датам</option></select>
        </div>
        @if($period === 'range')
            <div class="field" style="margin:0"><label for="al-ff">С</label><input id="al-ff" type="date" class="input" wire:model.live="from"></div>
            <div class="field" style="margin:0"><label for="al-ft">По</label><input id="al-ft" type="date" class="input" wire:model.live="to"></div>
        @endif
        <div class="field" style="margin:0"><label for="al-fc">Кампания</label>
            <select id="al-fc" class="input" wire:model.live="campaign">
                <option value="">Все кампании</option>
                <option value="none">Без кампании</option>
                @foreach($campaigns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <a class="btn btn-outline" href="{{ $pdfUrl }}">⬇ PDF по фильтрам</a>
    </div>
    @if($period === 'range')<p class="muted small" style="margin-top:-4px">Показаны только ссылки, которые работали в выбранные даты (выключенные до начала периода скрыты), и переходы, визиты и регистрации за эти даты.</p>@endif

    <div class="card table-wrap">
        <table class="table adl">
            <thead><tr><th>Название</th><th>Ссылка</th><th>Создана</th><th class="num" title="Переходов">Перех.</th><th class="num" title="Уникальных переходов">Уник.</th><th class="num" title="Визитов">Виз.</th><th class="num" title="Регистраций">Рег.</th><th>Последний</th><th></th></tr></thead>
            <tbody>
            @forelse($links as $l)
                <tr wire:key="al{{ $l->id }}" @class(['muted' => ! $l->is_active])>
                    <td><b>{{ $l->name }}</b>@unless($l->is_active) <span class="badge">выключена</span>@endunless @if($l->campaign)<div class="small">{{ $l->campaign->name }}</div>@endif @if($l->note)<div class="small muted">{{ $l->note }}</div>@endif<div class="small muted">→ {{ $l->target_path ?: '/' }}</div></td>
                    <td class="adl-link">
                        <code class="small" title="{{ $l->url() }}">{{ $l->code }}</code>
                        <button type="button" class="btn btn-ghost btn-sm adl-copy" title="Скопировать ссылку {{ $l->url() }}" aria-label="Скопировать ссылку" onclick="navigator.clipboard.writeText(@js($l->url())).then(()=>{this.textContent='✓';setTimeout(()=>this.textContent='⧉',1500)})">⧉</button>
                    </td>
                    <td class="adl-date">{{ $l->created_at->format('d.m.y H:i') }}</td>
                    <td class="num"><b>{{ $l->clicks_count }}</b></td>
                    <td class="num">{{ $l->unique_count }}</td>
                    <td class="num">{{ $l->visits_count }}</td>
                    <td class="num">{{ $l->users_count }}</td>
                    <td class="adl-date">{{ $l->clicks_max_clicked_at ? \Illuminate\Support\Carbon::parse($l->clicks_max_clicked_at)->format('d.m.y H:i') : '—' }}</td>
                    <td style="white-space:nowrap"><button type="button" class="btn btn-outline btn-sm" wire:click="open('{{ $l->id }}')" aria-expanded="{{ $openId === $l->id ? 'true' : 'false' }}">{{ $openId === $l->id ? 'Свернуть' : 'Ещё' }}</button></td>
                </tr>
                @if($openId === $l->id)
                    <tr wire:key="alo{{ $l->id }}"><td colspan="9">
                        <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-bottom:12px">
                            <div class="field" style="margin:0;min-width:260px"><label for="al-r">Название</label><input id="al-r" class="input" wire:model="renameTo" maxlength="120"></div>
                            <button type="button" class="btn btn-outline btn-sm" wire:click="rename">Сохранить название</button>
                            <div class="field" style="margin:0;min-width:200px"><label for="al-m">Кампания</label>
                                <select id="al-m" class="input" wire:model="moveTo"><option value="">Без кампании</option>@foreach($campaigns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                            </div>
                            <button type="button" class="btn btn-outline btn-sm" wire:click="moveLink">Сохранить кампанию</button>
                            <div class="field" style="margin:0;min-width:260px"><label for="al-pt">Страница перехода</label><input id="al-pt" class="input" list="al-targets" wire:model="retarget" maxlength="250" placeholder="Пусто — главная"></div>
                            <button type="button" class="btn btn-outline btn-sm" wire:click="saveTarget" data-confirm="Сменить страницу? Уже размещённая ссылка начнёт вести на новую страницу.">Сохранить страницу</button>
                            <button type="button" class="btn btn-outline btn-sm" wire:click="toggle('{{ $l->id }}')">{{ $l->is_active ? 'Выключить ссылку' : 'Включить ссылку' }}</button>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="resetStats('{{ $l->id }}')" data-confirm="Сбросить статистику переходов этой ссылки?">Сбросить статистику</button>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="remove('{{ $l->id }}')" data-confirm="Удалить ссылку и статистику? Ссылка перестанет работать.">Удалить</button>
                        </div>
                        @error('renameTo')<p class="err">{{ $message }}</p>@enderror
                        @error('retarget')<p class="err">{{ $message }}</p>@enderror
                        <div class="grid grid-2">
                            <div>
                                <h4 style="margin:0 0 6px">Города</h4>
                                @forelse($cities as $c)<div class="small">{{ $c->c }}: <b>{{ $c->n }}</b></div>@empty<p class="muted small">Переходов пока нет.</p>@endforelse
                            </div>
                            <div>
                                <h4 style="margin:0 0 6px">Последние переходы</h4>
                                <table class="table" style="margin:0">
                                    <thead><tr><th>Время</th><th>Город</th><th>Регион</th><th></th></tr></thead>
                                    <tbody>
                                    @forelse($clicks as $c)
                                        <tr wire:key="c{{ $c->id }}"><td>{{ $c->clicked_at->format('d.m.Y H:i:s') }}</td><td>{{ $c->city ?: '—' }}</td><td>{{ $c->region ?: '—' }}</td><td class="small muted">{{ $c->is_unique ? 'новый' : 'повторный' }}</td></tr>
                                    @empty
                                        <tr><td colspan="4" class="muted">Переходов пока нет.</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                                @if($clicks->count() >= $limit)<button type="button" class="btn btn-ghost btn-sm" wire:click="more">Показать ещё</button>@endif
                            </div>
                        </div>
                    </td></tr>
                @endif
            @empty
                <tr><td colspan="9" class="muted">{{ $period === 'range' || $campaign !== '' ? 'По выбранным фильтрам ссылок нет.' : 'Ссылок пока нет. Создайте первую выше.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p class="muted small" style="margin-top:10px">Визит — посещение сайта человеком, пришедшим по ссылке (одна серия просмотров). Регистрация — человек, зарегистрировавшийся в течение 30 дней после перехода с того же браузера. Город определяется по IP и может быть приблизительным; сам адрес не хранится.</p>
</div>
