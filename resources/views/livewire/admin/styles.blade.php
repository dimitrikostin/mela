<div>
    @include('admin._nav', ['active' => 'styles'])
    <h1>Оформление</h1>
    <p class="muted">Логотипы, изображение в шапке, письма и предпросмотр шаблонов. Темы сайта фиксированные: светлая «Неон» по умолчанию и «Неон тёмная» по выбору посетителя.</p>
    @include('partials.flash')

    <div class="card" style="max-width:980px;margin-bottom:18px">
        <h2 style="margin-top:0">Логотипы</h2>
        <p class="muted small" style="margin-top:-6px">В шапке — небольшой символ рядом с названием мела.рф. В подвале — крупный логотип с надписью, он заменяет текстовое название. Пока файл не загружен, на сайте остаётся текст.</p>
        <form wire:submit="saveLogos">
            <div class="grid grid-2">
                @foreach (['header' => ['logoHeader', 'logoHeaderH', 'Символ для шапки', 'Квадратный или почти квадратный знак без надписи.'], 'footer' => ['logoFooter', 'logoFooterH', 'Логотип для подвала', 'Символ с надписью мела.рф под ним.'], 'doc' => ['logoDoc', 'logoDocH', 'Логотип для документов', 'В счёте-квитанции (PDF, в кабинете и в письме об оплате). Не загружен — берётся логотип подвала. Лучше PNG: SVG в PDF рисуется упрощённо.']] as $__slot => [$__f, $__hf, $__l, $__hint])
                    <div class="field">
                        <label for="lg-{{ $__slot }}">{{ $__l }}</label>
                        <div class="logo-prev logo-prev-{{ $__slot }}">
                            @if($logoPreview[$__slot])
                                <img src="{{ $logoPreview[$__slot] }}" alt="" style="height:{{ $this->{$__hf} }}px">
                            @elseif($this->{$__f})
                                <span class="muted small">SVG проверится при сохранении</span>
                            @else
                                <span class="brand">мела<span>.рф</span></span>
                            @endif
                        </div>
                        <input id="lg-{{ $__slot }}" type="file" wire:model="{{ $__f }}" accept=".png,.svg,image/png,image/svg+xml">
                        <div wire:loading wire:target="{{ $__f }}" class="small muted">Загружается…</div>
                        @error($__f)<p class="err">{{ $message }}</p>@enderror
                        <p class="muted small">{{ $__hint }} PNG с прозрачным фоном или SVG, до 1 МБ.</p>
                        <label for="lgh-{{ $__slot }}" class="small">Высота{{ $__slot === 'doc' ? ' в документе' : ' на сайте' }}: {{ $this->{$__hf} }} px</label>
                        <input id="lgh-{{ $__slot }}" type="range" min="{{ \App\Support\Logo::SLOTS[$__slot]['min'] }}" max="{{ \App\Support\Logo::SLOTS[$__slot]['max'] }}" step="2" wire:model.live="{{ $__hf }}" style="width:100%">
                        @if($logoSaved[$__slot])<button type="button" class="btn btn-ghost btn-sm" wire:click="removeLogo('{{ $__slot }}')" data-confirm="Удалить логотип? На его месте будет текст мела.рф.">Удалить</button>@endif
                    </div>
                @endforeach
            </div>
            <p class="muted small">SVG принимается только «простой»: без скриптов, встроенного HTML и ссылок на внешние файлы, текст переведён в кривые. Логотип показывается и в светлой, и в тёмной теме — проверьте, что он читается на обоих фонах.</p>
            <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="saveLogos,logoHeader,logoFooter,logoDoc">Сохранить</button>
        </form>
    </div>

    <div class="card" style="max-width:980px;margin-bottom:18px">
        <h2 style="margin-top:0">Изображение в шапке</h2>
        <p class="muted small" style="margin-top:-6px">Показывается на главной и в разделах «Вакансии», «Услуги» и «Заявки», под цветной заливкой темы.</p>

        @if($heroEnv && $heroSource !== 'env')
            <div class="alert alert-warn small">В .env задан HERO_IMAGE_URL, но это не ссылка вида https://…: он не используется, работают настройки ниже. Исправьте или уберите его из .env.</div>
        @elseif($heroEnv)
            <div class="alert alert-info small">Сейчас изображение задано в .env сервера (HERO_IMAGE_URL: {{ \Illuminate\Support\Str::limit($heroEnv, 80) }}) — оно важнее настроек ниже, поэтому загруженный здесь файл на сайте не показывается. Чтобы управлять отсюда, уберите HERO_IMAGE_URL из .env и выполните config:clear.</div>
        @endif

        @if($heroLive)
            <p class="small">Сейчас на сайте: <a href="{{ $heroLive }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($heroLive, 90) }}</a>
                <span x-data="{s:'…'}" x-init="let i=new Image();i.onload=()=>s='загружается в браузере ✓';i.onerror=()=>s='браузер НЕ может загрузить файл ✗ — проверьте, что файл публичный и что CSP в nginx (img-src) разрешает этот домен';i.src=@js($heroLive)" x-text="s" class="muted"></span></p>
        @else
            <p class="small muted">Сейчас изображение в шапке не показывается.</p>
        @endif

        <form wire:submit="saveHero">
            <label class="switch"><input type="checkbox" role="switch" wire:model.live="heroOn"><i></i><span>Показывать изображение</span><em>{{ $heroOn ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>

            <div class="field" style="margin-top:12px">
                <label for="hu">Ссылка на изображение (например, на файл в публичном бакете S3)</label>
                <input id="hu" class="input" type="url" wire:model.live.debounce.600ms="heroUrl" placeholder="https://…/site/hero.jpg">
                @error('heroUrl')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="hi">…или загрузите файл</label>
                <input id="hi" type="file" wire:model="heroImage" accept="image/jpeg,image/png,image/webp">
                <div wire:loading wire:target="heroImage" class="small muted">Загружается…</div>
                @error('heroImage')<p class="err">{{ $message }}</p>@enderror
                <p class="muted small">JPG, PNG или WebP до 6 МБ, лучше широкое (от 1600 px). Файл сохраняется в хранилище сайта; если указана ссылка, используется ссылка.</p>
                @if($heroSaved && ! $heroImage)<button type="button" class="btn btn-ghost btn-sm" wire:click="removeHeroImage" data-confirm="Удалить загруженный файл?">Удалить загруженный файл</button>@endif
            </div>

            <div class="grid grid-2">
                <div class="field"><label for="hm">Как разместить</label>
                    <select id="hm" class="input" wire:model.live="heroMode">@foreach(\App\Support\Hero::MODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                </div>
                <div class="field"><label for="ho">Плотность цветной заливки: {{ $heroOverlay }}%</label>
                    <input id="ho" type="range" min="30" max="90" step="5" wire:model.live="heroOverlay" style="width:100%">
                    <p class="muted small">Больше — цвета темы насыщеннее, картинка бледнее.</p></div>
            </div>

            @if($heroPreview)
                <div class="hero home-hero hero-img hero-{{ $heroMode }}" style="--hero-img:url('{{ $heroPreview }}');--hero-ov:{{ $heroOverlay / 100 }};margin:8px 0 16px;border-radius:12px;padding:22px 20px">
                    <span class="hero-layer" aria-hidden="true"></span><span class="hero-layer2" aria-hidden="true"></span><span class="hero-veil" aria-hidden="true"></span>
                    <h1 style="font-size:1.4rem;margin:0">Недвижимость без посредников</h1>
                </div>
            @endif

            <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="saveHero,heroImage">Сохранить</button>
        </form>
    </div>

    <div class="card" style="max-width:980px">
        <h2 style="margin-top:0">Письма</h2>
        <p class="muted small">Все письма оформлены одинаково, в цветах сайта (тема «Неон»): тёмная шапка с градиентом, как на главной, зелёные кнопки. Выбор цветов убран. Ниже — как выглядит каждое письмо.</p>

        <h3 style="margin:16px 0 8px">Предпросмотр</h3>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px">
            <select class="input" style="max-width:260px" wire:model.live="mailPreviewT">
                @foreach (\App\Http\Controllers\MailPreviewController::TEMPLATES as $__k => $__l)<option value="{{ $__k }}">{{ $__l }}</option>@endforeach
            </select>
            <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="{{ route('admin.styles.mail-preview', ['t' => $mailPreviewT]) }}">Открыть отдельно</a>
        </div>
        {{-- srcdoc, а не src: письмо показывается, даже если веб-сервер запрещает встраивать страницы сайта во фрейм (X-Frame-Options/CSP) --}}
        <iframe class="mail-preview" title="Предпросмотр письма" sandbox="allow-popups allow-popups-to-escape-sandbox" srcdoc="{{ $mailHtml }}" wire:key="mp-{{ $mailPreviewT }}"></iframe>
    </div>

</div>
