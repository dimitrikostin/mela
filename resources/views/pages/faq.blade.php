@php
$faq = config('faq');
$faqIcons = ['info', 'user', 'shield'];
@endphp
<x-layouts.app title="Вопросы и ответы">
    @php
        \App\Support\Seo::set(['description' => config('seo.static.faq')]);
    @endphp
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
    <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></symbol>
    <symbol id="i-briefcase" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/></symbol>
    <symbol id="i-clipboard" viewBox="0 0 24 24"><path d="M9 4h6a1 1 0 0 1 1 1v1H8V5a1 1 0 0 1 1-1z"/><path d="M8 6H6a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-2M9 12h6M9 16h4"/></symbol>
    <symbol id="i-wrench" viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.1L3.5 17.2a1.8 1.8 0 0 0 2.6 2.6l5.8-5.8a4 4 0 0 0 5.1-5.4l-2.4 2.4-2.1-.5-.5-2.1z"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/></symbol>
    <symbol id="i-card" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
    <symbol id="i-chat" viewBox="0 0 24 24"><path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9l-5 4V6a1 1 0 0 1 1-1z"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/></symbol>
    <symbol id="i-star" viewBox="0 0 24 24"><path d="M12 3.5l2.7 5.6 6.1.8-4.5 4.2 1.1 6.1L12 17.3 6.6 20.2l1.1-6.1L3.2 9.9l6.1-.8z"/></symbol>
    <symbol id="i-user-plus" viewBox="0 0 24 24"><circle cx="10" cy="8" r="4"/><path d="M2.5 21c0-4 3.4-6.5 7.5-6.5M18 14v6M15 17h6"/></symbol>
    <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15zM10 21h4"/></symbol>
    <symbol id="i-link" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></symbol>
    </defs></svg>
    
    <section class="hero faq-hero" style="margin-bottom:28px">
        <div>
            <h1>Вопросы и ответы</h1>
            <p>Как пользоваться сайтом: объявления, чат с продавцом, тарифы и оплата.</p>
            <div class="chips">
                @foreach(array_keys($faq) as $i => $group)
                    <a class="chip" href="#g{{ $i }}">{{ $group }}</a>
                @endforeach
            </div>
        </div>
    </section>

    @foreach($faq as $group => $items)
        <section class="faq-group" id="g{{ $loop->index }}">
            <h2><span class="fg-ico"><svg><use href="#i-{{ $faqIcons[$loop->index] ?? 'info' }}"/></svg></span>{{ $group }}</h2>
            @if($group === 'Оплата и возвраты')
                <div class="faq-pay" aria-label="Стоимость в цифрах">
                  <div class="fp fp-vac"><b>2</b><span>вакансии бесплатно после проверки компании, на 12 месяцев</span></div>
                  <div class="fp fp-srv"><b>30 дней</b><span>размещение услуги бесплатно, дальше — по тарифу на {{ \App\Services\ExecutorBillingService::periodDays() }} {{ trans_choice('день|дня|дней', \App\Services\ExecutorBillingService::periodDays()) }}</span></div>
                  <div class="fp fp-req"><b>1, 5, 10</b><span>вакансий в пакете: чем больше пакет, тем дешевле каждая</span></div>
                  <div class="fp"><b>0 ₽</b><span>регистрация, профиль и заявки</span></div>
                </div>
            @endif
            @foreach($items as [$q, $a])
                <details class="faq-item" id="q{{ $loop->parent->index }}-{{ $loop->index }}">
                    <summary>{{ $q }}</summary>
                    <div class="faq-a">{!! $a !!}</div>
                </details>
            @endforeach
        </section>
    @endforeach

    <div class="card" style="text-align:center">
        <h3>Не нашли ответ?</h3>
        <p class="muted">Напишите в поддержку из личного кабинета или зарегистрируйтесь, чтобы начать.</p>
        <div class="actions" style="justify-content:center">
            @auth
                <a class="btn btn-primary" href="{{ auth()->user()->homeUrl() }}">В кабинет</a>
            @else
                <a class="btn btn-primary" href="{{ route('register') }}">Регистрация</a>
            @endauth
        </div>
    </div>
    {{-- Ссылка на конкретный вопрос (#q1-2, например из ответа поддержки): раскрываем его и прокручиваем к нему --}}
    <script>
    (function(){function open(){var id=location.hash.slice(1);if(!/^q\d+-\d+$/.test(id))return;var d=document.getElementById(id);if(d){d.open=true;d.scrollIntoView({block:'center'});}}
    open();window.addEventListener('hashchange',open);})();
    </script>
</x-layouts.app>
