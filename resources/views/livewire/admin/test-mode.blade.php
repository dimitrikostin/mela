<div>
    @include('admin._nav', ['active' => 'test-mode'])
    <h1>Тестовый режим</h1>
    @include('partials.flash')

    <div class="card" style="max-width:720px">
        <p class="muted">Для демонстрации клиенту или тестового поддомена. Каждый переключатель работает отдельно, но только пока включён главный. Выключили главный: сайт сразу работает как боевой.</p>

        <form wire:submit="save">
            <label class="switch"><input type="checkbox" role="switch" wire:model.live="enabled"><i></i><span>Включить тестовый режим</span><em>{{ $enabled ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>

            <div style="margin:14px 0 4px;display:grid;gap:10px">
                <label class="check"><input type="checkbox" wire:model="pay"> <span>Оплата без Robokassa <span class="muted small">— платёж проходит как тестовый, деньги не списываются; пока галочка стоит и тестовый режим включён, Robokassa не используется</span></span></label>
                <label class="check"><input type="checkbox" wire:model="no2fa"> <span>Вход без кода из письма <span class="muted small">— двухфакторная аутентификация отключена, достаточно логина и пароля тестовой учётной записи</span></span></label>
                <label class="check"><input type="checkbox" wire:model="mailLog"> <span>Письма в журнал <span class="muted small">— наружу ничего не уходит, письма пишутся в storage/logs/laravel.log</span></span></label>
                <label class="check"><input type="checkbox" wire:model="cityDialog"> <span>Окно «Ваш город …?» <span class="muted small">— новому посетителю один раз за сессию (например, в приватном окне браузера) показывается вопрос «Ваш город … — Да / Нет», по «Нет» открывается выбор города с поиском. Дальше выбор запоминается, а после входа город берётся из профиля. Город по IP в тестовом режиме по-прежнему не определяется</span></span></label>
                <label class="check"><input type="checkbox" wire:model="restrict"> <span>Открыть сайт только с разрешённых IP <span class="muted small">— с остальных адресов будет ошибка 403</span></span></label>
            </div>

            <div class="field">
                <label class="check"><input type="checkbox" wire:model.live="bannerOn"> <span>Полоса с предупреждением вверху сайта</span></label>
                @if($bannerOn)
                    <label for="tmb" class="small" style="margin-top:8px">Текст полосы</label>
                    <input id="tmb" class="input" maxlength="200" wire:model.live.debounce.400ms="banner" placeholder="{{ \App\Support\TestMode::defaultBanner() }}">
                    <p class="muted small">Пусто — стандартный текст (он в подсказке поля). Например: «Сайт в разработке: оплата на стадии подключения» или «Оплата только демонстрационная». До 200 символов, без разметки.</p>
                    <div style="background:var(--warn);color:#fff;text-align:center;font-size:13px;padding:4px 8px;border-radius:6px">{{ trim($banner) !== '' ? $banner : \App\Support\TestMode::defaultBanner() }}</div>
                    @error('banner')<p class="err">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="field">
                <label for="ips">Разрешённые IP-адреса (по одному в строке)</label>
                <textarea id="ips" class="input" style="min-height:90px" wire:model="ips" placeholder="203.0.113.10&#10;198.51.100.0/24"></textarea>
                <p class="muted small">Ваш текущий адрес: <b>{{ $myIp }}</b>
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="addMyIp">Добавить мой IP</button></p>
                @error('ips')<p class="err">{{ $message }}</p>@enderror
            </div>

            <button class="btn btn-primary" type="submit">Сохранить</button>
        </form>
    </div>
    <div class="card" style="max-width:720px;margin-top:18px">
        <h2 style="margin-top:0">Dev-платежи</h2>
        <p class="muted small">Сайт открыт всем, но оплачивать могут только пользователи из списка (по e-mail аккаунта). Остальные видят «Онлайн-оплата пока недоступна». Платёж для списка — тестовый или реальный, по настройке Robokassa ниже. Работает независимо от тестового режима.</p>
        <form wire:submit="savePayWhitelist">
            <label class="switch"><input type="checkbox" role="switch" wire:model.live="payWlOn"><i></i><span>Оплата только для списка</span><em>{{ $payWlOn ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>
            <div class="field" style="margin-top:12px">
                <label for="pwl">E-mail пользователей, которым можно платить</label>
                <textarea id="pwl" class="input" rows="4" wire:model="payWl" placeholder="по одному в строке"></textarea>
                @error('payWl')<p class="err">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary" type="submit">Сохранить</button>
        </form>
    </div>

    <div class="card" style="max-width:720px;margin-top:18px">
        <h2 style="margin-top:0">Robokassa</h2>
        <p class="muted small">Сейчас оплата для вас принимается: <b>{{ ['robokassa' => 'через Robokassa', 'fake' => 'тестовой кнопкой без денег', 'disabled' => 'никак (онлайн-оплата недоступна)'][$rkDriver] ?? $rkDriver }}</b>@if($rkDriver === 'disabled' && \App\Support\PayWhitelist::on() && ! \App\Support\PayWhitelist::allows(auth()->user())) <span class="muted">— ваш e-mail не в списке «Dev-платежи»; пользователи из списка платят {{ \App\Payments\Robokassa::switchedOn() ? 'через Robokassa ('.(\App\Payments\Robokassa::testMode() ? 'тестовые платежи' : 'реальные платежи').')' : 'так же, как остальные' }}</span>@endif.
            Логин и пароли магазина хранятся только в .env сервера, здесь их нет. Алгоритм подписи: <b>{{ $rkAlgo }}</b> (ROBOKASSA_HASH, должен совпадать с настройкой магазина).</p>
        <ul class="small" style="margin:6px 0 12px">
            <li>Тестовые платежи: {!! $rkMissingTest ? '<span class="err">не настроены — нет '.e(implode(', ', $rkMissingTest)).'</span>' : 'настроены' !!}</li>
            <li>Реальные платежи: {!! $rkMissingLive ? '<span class="err">не настроены — нет '.e(implode(', ', $rkMissingLive)).'</span>' : 'настроены' !!}</li>
            <li>Возвраты через API: {!! $rkRefunds ? 'настроены (пароль №3)' : '<span class="err">нет ROBOKASSA_PASSWORD3</span> — возврат по оплате через Robokassa не пройдёт' !!}</li>
        </ul>

        <form wire:submit="saveRobokassa">
            <label class="switch"><input type="checkbox" role="switch" wire:model.live="rkOn"><i></i><span>Принимать оплату через Robokassa</span><em>{{ $rkOn ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>
            <div style="margin:14px 0 4px;display:grid;gap:10px">
                @if($__rkLock = \App\Payments\Robokassa::lockedMode())
                    <div class="alert alert-info small">Режим закреплён в .env сервера: <b>ROBOKASSA_MODE={{ $__rkLock }}</b> — {{ $__rkLock === 'test' ? 'здесь проходят только тестовые платежи (IsTest=1), деньги не списываются' : 'здесь проходят только реальные платежи' }}. Переключатель ниже не действует.</div>
                @endif
                @if(config('services.robokassa.own_callbacks'))
                    <div class="alert alert-info small">Адреса этого сайта передаются в каждом запросе: ResultUrl2 ({{ route('robokassa.result2') }}), SuccessUrl2 и FailUrl2. Оплату подтверждает уведомление ResultUrl2 или запрос статуса в Robokassa (на странице возврата, кнопкой «Проверить», каждые 5 минут). ROBOKASSA_OWN_CALLBACKS=true.</div>
                @endif
                <label class="check"><input type="radio" name="rkmode" wire:model="rkMode" value="test" @disabled($__rkLock)> <span>Тестовые платежи <span class="muted small">— IsTest=1 и тестовые пароли, деньги не списываются</span></span></label>
                <label class="check"><input type="radio" name="rkmode" wire:model="rkMode" value="live" @disabled(\App\Payments\Robokassa::lockedMode())> <span>Реальные платежи <span class="muted small">— боевые пароли, с карт списываются деньги</span></span></label>
                <label class="check"><input type="checkbox" wire:model="rkIframe"> <span>Окно оплаты поверх сайта (iframe) <span class="muted small">— без галочки покупатель уходит на страницу Robokassa и возвращается по Success/Fail URL</span></span></label>
                <label class="check"><input type="checkbox" wire:model="rkReceipt"> <span>Передавать чек 54-ФЗ <span class="muted small">— позиции из счёта сайта уходят в Robokassa (Receipt), чек формирует и отправляет покупателю Robokassa. Включайте, только если фискализация подключена в магазине Robokassa (ставка: ROBOKASSA_TAX, система налогообложения: ROBOKASSA_SNO)</span></span></label>
            </div>
            @error('rk')<p class="err">{{ $message }}</p>@enderror
            <button class="btn btn-primary" type="submit">Сохранить</button>
        </form>

        <h3>Адреса для технических настроек магазина</h3>
        <p class="muted small">Метод отсылки данных — GET или POST, оба принимаются. Оплату подтверждает только Result URL (подпись паролем №2) или запрос статуса; Success URL лишь показывает покупателю итог.</p>
        @if(config('services.robokassa.own_callbacks'))<p class="small alert alert-info">Этот сайт передаёт свои адреса возврата в каждом запросе (ResultUrl2, SuccessUrl2, FailUrl2). В технических настройках магазина Robokassa оставьте адреса <b>боевого</b> сайта (https://мена.рф/payments/robokassa/…), эти вписывать не нужно.</p>@endif
        <table class="table small">
            <tr><td>Result URL</td><td><code>{{ route('robokassa.result') }}</code></td></tr>
            <tr><td>Success URL</td><td><code>{{ route('robokassa.success') }}</code></td></tr>
            <tr><td>Fail URL</td><td><code>{{ route('robokassa.fail') }}</code></td></tr>
        </table>

        @if($rkRecent->isNotEmpty())
            <h3>Последние попытки оплаты</h3>
            <p class="muted small">Если ответ Robokassa не пришёл, статус каждые 5 минут проверяет команда <code>payments:robokassa-sync</code>. Здесь можно проверить вручную.</p>
            <table class="table small">
                <tr><th>InvId</th><th>Счёт</th><th>Сумма</th><th>Режим</th><th>Статус</th><th>Создан</th><th></th></tr>
                @foreach($rkRecent as $g)
                    <tr wire:key="gp-{{ $g->id }}">
                        <td>{{ $g->id }}</td>
                        <td>{{ ($g->meta ?? [])['invoice'] ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format($g->amount_kopecks) }}</td>
                        <td>{{ $g->is_test ? 'тест' : 'боевой' }}</td>
                        <td>{{ \App\Models\GatewayPayment::STATUSES[$g->status] ?? $g->status }}@if($g->state_code) <span class="muted">({{ $g->state_code }})</span>@endif
                            @if($g->last_error)<br><span class="err">{{ \Illuminate\Support\Str::limit($g->last_error, 120) }}</span>@endif</td>
                        <td>{{ $g->created_at->format('d.m H:i') }}</td>
                        <td>@if($g->status === 'pending')<button type="button" class="btn btn-ghost btn-sm" wire:click="checkGateway({{ $g->id }})">Проверить</button>@endif</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</div>
