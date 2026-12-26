<div>
    @include('admin._nav', ['active' => 'coming-soon'])
    <h1>Сайт-заглушка</h1>
    @include('partials.flash')

    @if($maintenanceOn)
        <div class="alert alert-warn" style="max-width:720px">Сейчас включён режим технических работ: он показывается вместо заглушки. Выключите его на странице «Техработы», чтобы посетители увидели одностраничник.</div>
    @endif

    <div class="card" style="max-width:720px">
        <p class="muted">Пока заглушка включена, все посетители видят только красивую страницу «скоро запуск» с описанием платформы, а любые другие адреса ведут на неё. Меню и разделы сайта недоступны. В <b>/admin</b> и на страницу входа можно попасть только с разрешённых IP и уже вошедшему администратору.</p>

        <form wire:submit="save">
            <label class="switch"><input type="checkbox" role="switch" wire:model.live="enabled"><i></i><span>Включить сайт-заглушку</span><em>{{ $enabled ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>

            <div class="field" style="margin-top:14px">
                <label for="launch">Когда запуск (подпись на странице)</label>
                <input id="launch" class="input" type="text" wire:model="launch" maxlength="80" placeholder="Например: Открываемся в декабре 2026">
                <p class="muted small">Необязательно. Если пусто, на странице будет просто «Скоро запуск».</p>
                @error('launch')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="ips">Разрешённые IP-адреса (по одному в строке)</label>
                <textarea id="ips" class="input" style="min-height:90px" wire:model="ips" placeholder="203.0.113.10&#10;198.51.100.0/24"></textarea>
                <p class="muted small">Ваш текущий адрес: <b>{{ $myIp }}</b>
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="addMyIp">Добавить мой IP</button></p>
                @error('ips')<p class="err">{{ $message }}</p>@enderror
                <label class="check" style="margin-top:8px"><input type="checkbox" wire:model="ipFull"> <span>Показывать сайт целиком с этих IP <span class="muted small">— можно работать с сайтом как обычно, пока остальные видят заглушку</span></span></label>
            </div>

            <div class="field">
                <label>Цветовая гамма</label>
                <p class="muted small">Основная остаётся по умолчанию. Предпросмотр ниже обновляется сразу, а на сайте гамма меняется после «Сохранить».</p>
                <div class="cs-pal">
                    @foreach($palettes as $slug => $pal)
                        <label class="cs-opt {{ $palette === $slug ? 'on' : '' }}" wire:key="pal{{ $slug }}">
                            <input type="radio" name="palette" value="{{ $slug }}" @checked($palette === $slug) wire:click="pick('{{ $slug }}')">
                            <span class="cs-sw" aria-hidden="true">
                                <i style="background:{{ $pal['vars']['bg'] }}"></i><i style="background:{{ $pal['vars']['plum'] }}"></i><i style="background:{{ $pal['vars']['vac'] }}"></i><i style="background:{{ $pal['vars']['srv'] }}"></i><i style="background:{{ $pal['vars']['req'] }}"></i>
                            </span>
                            <b>{{ $pal['name'] }}</b>
                        </label>
                    @endforeach
                    <label class="cs-opt {{ $palette === 'custom' ? 'on' : '' }}" wire:key="palcustom">
                        <input type="radio" name="palette" value="custom" @checked($palette === 'custom') wire:click="pick('custom')">
                        <span class="cs-sw" aria-hidden="true">
                            <i style="background:{{ $custom['bg'] ?? '#fff' }}"></i><i style="background:{{ $custom['plum'] ?? '#555' }}"></i><i style="background:{{ $custom['vac'] ?? '#555' }}"></i><i style="background:{{ $custom['srv'] ?? '#555' }}"></i><i style="background:{{ $custom['req'] ?? '#555' }}"></i>
                        </span>
                        <b>Своя гамма</b>
                    </label>
                </div>

                @if($palette === 'custom')
                    <div class="cs-custom">
                        @foreach($keys as $k => $label)
                            <label class="cs-color"><input type="color" wire:model.live.debounce.250ms="custom.{{ $k }}"><span>{{ $label }}<em class="muted small"> {{ $custom[$k] ?? '' }}</em></span></label>
                        @endforeach
                    </div>
                    <p class="muted small">Светлые плашки, линии и тени подбираются из этих цветов автоматически. Проверьте, чтобы текст хорошо читался на фоне.</p>
                @else
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="copyToCustom">Взять эту гамму за основу своей</button>
                @endif
            </div>

            <div class="field">
                <label>Предпросмотр</label>
                <iframe class="cs-prev" src="{{ $previewUrl }}" title="Предпросмотр страницы-заглушки" loading="lazy" wire:key="prev{{ md5($previewUrl) }}"></iframe>
            </div>

            <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="save">Сохранить</button>
            <a class="btn btn-ghost" href="{{ url('/') }}" target="_blank" rel="noopener">Открыть главную</a>
        </form>
    </div>
</div>
