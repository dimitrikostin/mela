<div>
    @include('admin._nav', ['active' => 'seo'])
    <h1>SEO</h1>
    <p class="muted">Заголовки (title) и описания (description) главных страниц для Яндекса и других поисковиков. У каждой страницы один основной запрос — он стоит в начале заголовка и в описании. Пустое поле — текст по умолчанию (он показан серым). Страницы вакансий, услуг, заявок и исполнителей получают заголовок и описание сами: из названия, города, цены и текста объявления.</p>
    @include('partials.flash')

    <div class="card" style="margin-bottom:16px">
        <h3 style="margin-top:0">Индексация</h3>
        <ul class="small" style="margin:0;padding-left:18px">
            <li>Индексируется только <b>{{ $host }}</b>. Остальные адреса (dev, админка) отдают <code>noindex</code> и robots.txt с запретом всего.</li>
            <li>Сейчас: @if($indexable)<b>индексация открыта</b>@else<b style="color:var(--danger,#c0392b)">тестовый режим включён — весь сайт закрыт от индексации</b>@endif.</li>
            <li>Кабинеты, админка, вход, регистрация, поиск и служебные адреса закрыты всегда.</li>
            <li><a href="{{ $base }}/robots.txt" target="_blank" rel="noopener">robots.txt</a> · <a href="{{ $base }}/sitemap.xml" target="_blank" rel="noopener">sitemap.xml</a> (карта обновляется раз в 30 минут)</li>
        </ul>
    </div>

    <form wire:submit="save">
        <div class="card" style="margin-bottom:16px">
            <h3 style="margin-top:0">Яндекс Вебмастер</h3>
            <div class="field" style="max-width:420px">
                <label for="seo-v">Код подтверждения (мета-тег)</label>
                <input id="seo-v" class="input" wire:model="verification" maxlength="64" placeholder="например 1a2b3c4d5e6f7a8b">
                @error('verification')<p class="err">{{ $message }}</p>@enderror
                <p class="muted small">В Вебмастере: «Добавить сайт» → способ «Мета-тег» → скопируйте значение <code>content</code>. Тег появится на главной странице {{ $host }}.</p>
            </div>
        </div>

        @foreach($pages as $k => $p)
            <div class="card" style="margin-bottom:16px" wire:key="seo-{{ $k }}">
                <h3 style="margin-top:0">{{ $p['label'] }} <span class="muted small" style="font-weight:400">· основной запрос: «{{ $p['query'] }}»</span></h3>
                <div class="field"><label for="seo-{{ $k }}-t">Заголовок (title, до 70 знаков видно в выдаче)</label>
                    <input id="seo-{{ $k }}-t" class="input" wire:model="texts.{{ $k }}.title" maxlength="120" placeholder="{{ $p['title'] }}">
                    @error("texts.$k.title")<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="field"><label for="seo-{{ $k }}-d">Описание (description, 140–200 знаков)</label>
                    <textarea id="seo-{{ $k }}-d" class="input" rows="2" wire:model="texts.{{ $k }}.description" maxlength="250" placeholder="{{ $p['description'] }}"></textarea>
                    @error("texts.$k.description")<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="field" style="margin-bottom:0"><label for="seo-{{ $k }}-k">Ключевые слова (keywords, через запятую; Яндекс почти не учитывает)</label>
                    <input id="seo-{{ $k }}-k" class="input" wire:model="texts.{{ $k }}.keywords" maxlength="250" placeholder="{{ $p['keywords'] }}">
                </div>
            </div>
        @endforeach

        <button class="btn btn-primary" type="submit">Сохранить</button>
    </form>
</div>
