<x-layouts.app title="Правовые документы">
    @php
        \App\Support\Seo::set(['description' => config('seo.static.legal')]);
    @endphp
    @php
        $__groups = [
            'Пользование сайтом' => ['terms', 'privacy', 'consent', 'distribution', 'cookies', 'mailing'],
            'Оплата и возвраты' => ['offer', 'refund'],
            'Правила площадки' => ['listing_rules', 'safety', 'recommendations'],
        ];
        $__docs = (array) config('slonj.documents');
        $__op = \App\Support\Operator::info();
    @endphp
    <div class="card legal-page" style="max-width:980px">
        <h1>Правовые документы</h1>
        <p class="muted">Все документы открываются в PDF. Нажмите на название, чтобы прочитать полный текст.</p>
        @if(! is_file(public_path('docs/privacy-policy.pdf')))<div class="alert alert-warn">Документы мела.рф готовятся и появятся здесь до запуска сайта.</div>@endif

        @foreach($__groups as $__g => $__keys)
            <h2 class="legal-h">{{ $__g }}</h2>
            <div class="legal-list">
                @foreach($__keys as $__k)
                    @continue(! isset($__docs[$__k]))
                    <div class="legal-row">
                        <div class="legal-name">@include('partials.doc', ['key' => $__k])</div>
                        <div class="legal-about muted">{{ $__docs[$__k]['about'] ?? '' }}</div>
                    </div>
                @endforeach
            </div>
        @endforeach

        <h2 class="legal-h">Цены</h2>
        <div class="legal-list">
            <div class="legal-row">
                <div class="legal-name"><a href="{{ route('tariffs') }}">Тарифы</a></div>
                <div class="legal-about muted">Два объявления в месяц бесплатно, стоимость следующих и срок публикации.</div>
            </div>
        </div>

        @if($__op['name'] || $__op['inn'] || $__op['email'])
            <h2 class="legal-h">Оператор сайта</h2>
            <p class="small">
                @if($__op['name']){{ $__op['name'] }}, самозанятый (налог на профессиональный доход)@endif
                @if($__op['inn'])<br>ИНН {{ $__op['inn'] }}@endif
                @if($__op['email'])<br>E-mail: <a href="mailto:{{ $__op['email'] }}">{{ $__op['email'] }}</a>@endif
            </p>
        @endif
    </div>
</x-layouts.app>
