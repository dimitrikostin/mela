<div>
    @include('me._nav', ['active' => 'account'])
    <h1>Аккаунт</h1>
    @include('partials.flash')

    <div class="card" style="padding:22px 26px">
        <h3 style="margin-top:0">Скачать мои данные</h3>
        <p class="muted">Всё, что вы вносили на сайт: профиль, @if($hasCompany)компания и вакансии, @endif @if($hasProfile)услуги и работы, @endif заявки, заказы, отзывы, ваши сообщения, платежи и согласия. Данные приходят одним ZIP-архивом: таблицы CSV (для Excel), PDF для чтения и папка <b>photos</b> с загруженными изображениями в исходном качестве. Пароль не выгружается; из переписки берутся только ваши сообщения.</p>
        <form method="POST" action="{{ route('account.export') }}">
            @csrf
            <div class="row" style="align-items:center;gap:18px;margin-bottom:10px">
                <label class="check"><input type="checkbox" name="formats[]" value="csv" checked> <span>CSV (таблицы)</span></label>
                <label class="check"><input type="checkbox" name="formats[]" value="pdf" checked> <span>PDF (для чтения)</span></label>
            </div>
            @error('formats')<p class="field-error">{{ $message }}</p>@enderror
            <div style="max-width:340px">
                <label class="label" for="exp-pass">Пароль для подтверждения</label>
                <div class="pw-wrap"><input id="exp-pass" class="input pw-input" type="password" name="password" autocomplete="current-password" required><x-pw-eye for="exp-pass" /></div>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="actions" style="margin-top:12px"><button class="btn btn-primary" type="submit">Скачать данные</button></div>
            <p class="muted small" style="margin-top:8px">Архив содержит персональные данные: храните его в надёжном месте. Скачать можно не чаще 5 раз в час.</p>
        </form>
    </div>

    <div class="card" style="padding:22px 26px;border-color:var(--danger,#c0392b)">
        <h3 style="margin-top:0">Удалить аккаунт</h3>
        <p class="muted">Аккаунт@if($hasCompany), компания и все вакансии@endif @if($hasProfile), профиль исполнителя с услугами и работами@endif и загруженные изображения исчезнут с сайта сразу: другие пользователи их больше не увидят, войти в аккаунт будет нельзя. Автопродление подписок отключится, неиспользованный оплаченный срок не возвращается. Ваши отзывы и переписка останутся у собеседников, но ваше имя в них заменится на «Удалённый аккаунт».</p>
        <p class="muted">Перед удалением скачайте свои данные: потом это сделать будет нельзя. Данные хранятся у нас в отключённом виде для разрешения споров и учёта платежей; ваш запрос на их полное уничтожение мы рассматриваем в соответствии с законом о персональных данных (обращайтесь через <a href="/docs/privacy-policy.pdf" target="_blank">политику обработки персональных данных</a>).</p>

        @foreach($blockers as $b)<div class="alert alert-warn small">{{ $b }}</div>@endforeach

        @if(! $deleting)
            <div class="actions"><button type="button" class="btn btn-danger" wire:click="startDelete" @disabled(count($blockers))>Удалить аккаунт…</button></div>
        @else
            <div style="max-width:380px">
                <x-input req label="Пароль" name="password" type="password" wire:model="password" autocomplete="current-password" />
                <x-input req label="Введите слово УДАЛИТЬ" name="confirmWord" wire:model="confirmWord" autocomplete="off" />
                <label class="check"><input type="checkbox" wire:model="understood"> <span>Я понимаю, что вернуть аккаунт самостоятельно будет нельзя</span></label>
                @error('understood')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="actions" style="margin-top:12px">
                <button type="button" class="btn btn-danger" wire:click="deleteAccount" wire:loading.attr="disabled">Удалить навсегда</button>
                <button type="button" class="btn btn-ghost" wire:click="cancelDelete">Отмена</button>
            </div>
        @endif
    </div>
</div>
