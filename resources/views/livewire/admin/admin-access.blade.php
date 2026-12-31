<div>
    @include('admin._nav', ['active' => 'admin-access'])
    <h1>Вход в админку</h1>
    @include('partials.flash')

    <div class="card" style="max-width:760px">
        <p class="muted">Админку можно открыть только на отдельном домене и только с разрешённых IP. На основном сайте ({{ $mainUrl }}) адрес /admin ведёт на главную, а с разрешённых IP — на домен админки. На домене админки нет заглушки и техработ, есть только вход и админка.</p>

        <form wire:submit="save">
            <div class="field">
                <label for="aa-host">Домен админки</label>
                <input id="aa-host" class="input" wire:model="host" placeholder="admin.мена.рф" autocomplete="off" @disabled($envHost !== '')>
                @error('host')<div class="err">{{ $message }}</div>@enderror
                <p class="muted small">Пусто — админка открывается на любом домене сайта. Домен должен указывать на сервер и быть в настройках nginx и сертификата. Сейчас вы на <b>{{ $myHost }}</b>.
                    @if($envHost !== '')<br><b>Задан в .env (ADMIN_HOST={{ $envHost }})</b> — меняется только там.@endif</p>
            </div>

            <div class="field">
                <label for="aa-ips">IP, с которых открывается админка</label>
                <textarea id="aa-ips" class="input" rows="5" wire:model="ips" placeholder="по одному в строке: 1.2.3.4 или сеть 1.2.3.0/24"></textarea>
                @error('ips')<div class="err">{{ $message }}</div>@enderror
                <p class="muted small">Пусто — с любых адресов (вход всё равно по паролю и второму фактору). Ваш IP сейчас: <b>{{ $myIp }}</b>
                    <button type="button" class="link-btn" wire:click="addMyIp">Добавить мой IP</button>
                    @if($envIps !== '')<br>Ещё разрешены из .env (ADMIN_IPS): {{ $envIps }}@endif</p>
            </div>

            <button class="btn btn-primary" type="submit">Сохранить</button>
        </form>
    </div>

    <div class="card" style="max-width:760px;margin-top:16px">
        <h3 style="margin-top:0">Если доступ потерян (сменился IP)</h3>
        <p class="muted small">На сервере в каталоге сайта:</p>
<pre class="small" style="white-space:pre-wrap">php artisan admin:access                        # показать домен и IP
php artisan admin:access --add-ip=1.2.3.4       # добавить IP
php artisan admin:access --remove-ip=1.2.3.4    # убрать IP
php artisan admin:access --clear-ips            # снять ограничение по IP
php artisan admin:access --host=off             # админка снова на любом домене</pre>
    </div>
</div>
