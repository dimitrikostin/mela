<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>мена.рф — скоро запуск</title>
<meta name="description" content="Доска объявлений: вещи, техника, транспорт и услуги. Скоро запуск.">
<style>
:root{
  --bg:#fcf7f6;--surface:#fff;--soft:#f5e8e4;--ink:#10081f;--mut:#6b6674;--line:#e3d6d4;
  --plum:#5c2d5f;--plum-d:#4f2752;--on-plum:#fff;
  --vac:#6a2f8f;--srv:#2a9d8f;--req:#2f6fd0;
  --vac-t:#efe5f5;--srv-t:#dff3f0;--req-t:#e3ecfa;
  --shadow:0 18px 40px -22px rgba(60,20,70,.35);
}
@media (prefers-color-scheme:dark){:root{
  --bg:#17131f;--surface:#211c2c;--soft:#2a2336;--ink:#f1ecf7;--mut:#a9a2b8;--line:#3a3249;
  --plum:#c79bd0;--plum-d:#d8b4df;--on-plum:#1c1226;
  --vac:#b98be0;--srv:#58c4b6;--req:#7fa8f0;
  --vac-t:#2e2240;--srv-t:#1c3430;--req-t:#1f2c47;
  --shadow:0 18px 40px -22px rgba(0,0,0,.7);
}}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.6 "Noto Sans","Segoe UI",Roboto,Arial,sans-serif;-webkit-font-smoothing:antialiased}
.wrap{max-width:1120px;margin:0 auto;padding:0 24px}
h1,h2,h3{line-height:1.15;letter-spacing:-.02em;margin:0}
p{margin:0}

/* Шапка */
.top{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:22px 0}
.logo{font-weight:800;font-size:26px;letter-spacing:-.03em}
.logo span{color:var(--plum)}
.soon{display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border-radius:999px;background:var(--surface);border:1px solid var(--line);font-weight:600;font-size:14px}
.soon i{width:8px;height:8px;border-radius:50%;background:var(--srv);box-shadow:0 0 0 0 var(--srv);animation:pulse 2.4s infinite}
@keyframes pulse{0%{box-shadow:0 0 0 0 color-mix(in srgb,var(--srv) 55%,transparent)}70%,100%{box-shadow:0 0 0 10px transparent}}

/* Первый экран */
.hero{display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:center;padding:20px 0 56px}
.hero h1{font-size:clamp(32px,4.5vw,54px);font-weight:800}
.hero h1 b{font-weight:800;background:linear-gradient(transparent 62%,color-mix(in srgb,var(--vac) 28%,transparent) 62%)}
.lead{margin-top:20px;font-size:clamp(17px,2vw,20px);color:var(--mut);max-width:34em}
.kinds{display:flex;flex-wrap:wrap;gap:10px;margin-top:28px}
.kind{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;font-weight:700;font-size:15px}
.kind i{width:9px;height:9px;border-radius:50%;background:currentColor}
.k-vac{background:var(--vac-t);color:var(--vac)}.k-srv{background:var(--srv-t);color:var(--srv)}.k-req{background:var(--req-t);color:var(--req)}
.launch{margin-top:30px;display:inline-flex;align-items:center;gap:12px;padding:14px 22px;border-radius:14px;background:var(--plum);color:var(--on-plum);font-weight:700;box-shadow:var(--shadow)}
.art{position:relative}
.art svg{display:block;width:100%;height:auto;overflow:visible}
.fl{animation:float 7s ease-in-out infinite}
.fl2{animation-delay:-2.3s;animation-duration:8s}
.fl3{animation-delay:-4.6s;animation-duration:9s}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-9px)}}

/* Разделы */
section{padding:56px 0}
.sec-h{max-width:640px;margin-bottom:36px}
.sec-h h2{font-size:clamp(26px,3.4vw,38px);font-weight:800}
.sec-h p{margin-top:12px;color:var(--mut);font-size:18px}
.three{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.card{position:relative;background:var(--surface);border:1px solid var(--line);border-radius:20px;padding:28px;box-shadow:var(--shadow);overflow:hidden}
.card::before{content:"";position:absolute;left:0;top:0;right:0;height:5px;background:var(--c)}
.card .ico{width:56px;height:56px;border-radius:16px;display:grid;place-items:center;background:var(--t);color:var(--c);margin-bottom:18px}
.card h3{font-size:22px;font-weight:800;margin-bottom:8px}
.card p{color:var(--mut)}
.card ul{list-style:none;margin:16px 0 0;padding:0;display:grid;gap:8px;font-size:15px}
.card li{display:flex;gap:10px}
.card li::before{content:"";flex:none;width:7px;height:7px;margin-top:9px;border-radius:50%;background:var(--c)}
.c-vac{--c:var(--vac);--t:var(--vac-t)}.c-srv{--c:var(--srv);--t:var(--srv-t)}.c-req{--c:var(--req);--t:var(--req-t)}

/* Как это работает */
.how{background:var(--soft);border-radius:32px;padding:56px 40px;margin:8px 0}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:28px;position:relative;counter-reset:s}
.steps::before{content:"";position:absolute;left:16.66%;right:16.66%;top:27px;border-top:2px dashed color-mix(in srgb,var(--plum) 45%,transparent)}
.step{position:relative;text-align:center;padding:0 8px}
.step .n{position:relative;width:56px;height:56px;margin:0 auto 18px;border-radius:50%;background:var(--plum);color:var(--on-plum);font-weight:800;font-size:22px;display:grid;place-items:center;box-shadow:0 0 0 8px var(--soft)}
.step h3{font-size:20px;font-weight:800;margin-bottom:8px}
.step p{color:var(--mut);font-size:15.5px}

/* Преимущества */
.why{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.why article{display:flex;gap:16px;padding:22px;border-radius:18px;background:var(--surface);border:1px solid var(--line)}
.why .wi{flex:none;width:44px;height:44px;border-radius:12px;background:var(--soft);color:var(--plum);display:grid;place-items:center}
.why h3{font-size:17px;font-weight:700;margin-bottom:4px;letter-spacing:-.01em}
.why p{color:var(--mut);font-size:15px}

/* Финал */
.end{margin:24px 0 8px;padding:56px 40px;border-radius:32px;background:var(--plum);color:var(--on-plum);text-align:center;position:relative;overflow:hidden}
.end h2{font-size:clamp(26px,3.6vw,40px);font-weight:800}
.end p{margin:14px auto 0;max-width:34em;opacity:.88;font-size:18px}
.end svg{position:absolute;opacity:.14;pointer-events:none}
footer{padding:36px 0 44px;color:var(--mut);font-size:14px;text-align:center}

@media (max-width:900px){
  .hero{grid-template-columns:1fr;padding-bottom:40px}
  .art{max-width:520px;margin:0 auto;width:100%}
  .three,.why{grid-template-columns:1fr}
  .steps{grid-template-columns:1fr;gap:34px}
  .steps::before{left:27px;right:auto;top:0;bottom:0;border-top:0;border-left:2px dashed color-mix(in srgb,var(--plum) 45%,transparent)}
  .step{text-align:left;padding-left:78px}
  .step .n{position:absolute;left:0;top:0;margin:0}
  .how,.end{padding:40px 22px;border-radius:24px}
}
@media (max-width:520px){.wrap{padding:0 18px}.top{padding:16px 0}.soon{font-size:13px;padding:7px 12px}}
@media (prefers-reduced-motion:reduce){.fl,.soon i{animation:none}html{scroll-behavior:auto}}
</style>
@if(!empty($paletteCss))<style>{!! $paletteCss !!}</style>@endif
</head>
<body>
<div class="wrap">
    <header class="top">
        <div class="logo">мена<span>.рф</span></div>
        <div class="soon"><i></i>{{ $launch ?: 'Скоро запуск' }}</div>
    </header>

    <main>
        <section class="hero">
            <div>
                <h1>Доска объявлений <b>для всех</b></h1>
                <p class="lead">Скоро здесь можно будет продать ненужное и купить нужное. Два объявления в месяц — бесплатно.</p>
                <div class="kinds" aria-label="Что будет на сайте">
                    <span class="kind k-vac"><i></i>Электроника</span>
                    <span class="kind k-srv"><i></i>Для дома</span>
                    <span class="kind k-req"><i></i>Транспорт</span>
                </div>
                <div class="launch">{{ $launch ?: 'Скоро запуск: заглядывайте к нам' }}</div>
            </div>

            <div class="art" aria-hidden="true">
                <svg viewBox="0 0 560 470" xmlns="http://www.w3.org/2000/svg" role="img">
                    <path d="M92 118c40-74 168-96 262-64 96 32 176 98 168 204-8 108-112 176-228 168-102-8-188-48-216-136-18-56-8-124 14-172z" fill="var(--soft)"/>
                    <circle cx="86" cy="92" r="9" fill="var(--srv)" opacity=".55"/>
                    <circle cx="512" cy="64" r="6" fill="var(--vac)" opacity=".5"/>
                    <circle cx="528" cy="400" r="11" fill="var(--req)" opacity=".4"/>
                    <path d="M54 360l10 22 22 10-22 10-10 22-10-22-22-10 22-10z" fill="var(--plum)" opacity=".35" transform="scale(.7) translate(40 280)"/>
                    <path d="M206 214C250 262 300 262 336 296M392 196C420 226 420 262 396 292" fill="none" stroke="var(--plum)" stroke-width="2.4" stroke-dasharray="3 9" stroke-linecap="round" opacity=".55"/>

                    <!-- Объявление -->
                    <g transform="translate(58 70) rotate(-5)"><g class="fl">
                        <rect width="236" height="150" rx="18" fill="var(--surface)" stroke="var(--line)" stroke-width="1.5"/>
                        <rect width="236" height="7" rx="3.5" y="0" fill="var(--vac)"/>
                        <rect x="20" y="28" width="38" height="38" rx="11" fill="var(--vac-t)"/>
                        <rect x="29" y="40" width="20" height="15" rx="3" fill="none" stroke="var(--vac)" stroke-width="2.4"/>
                        <path d="M35 40v-3a4 4 0 0 1 4-4h0a4 4 0 0 1 4 4v3" fill="none" stroke="var(--vac)" stroke-width="2.4"/>
                        <rect x="70" y="32" width="120" height="10" rx="5" fill="var(--ink)" opacity=".85"/>
                        <rect x="70" y="52" width="80" height="8" rx="4" fill="var(--mut)" opacity=".5"/>
                        <rect x="20" y="84" width="196" height="7" rx="3.5" fill="var(--mut)" opacity=".25"/>
                        <rect x="20" y="100" width="150" height="7" rx="3.5" fill="var(--mut)" opacity=".25"/>
                        <rect x="20" y="120" width="64" height="18" rx="9" fill="var(--vac-t)"/>
                        <rect x="92" y="120" width="52" height="18" rx="9" fill="var(--vac-t)"/>
                    </g></g>

                    <!-- Объявление -->
                    <g transform="translate(300 128) rotate(4)"><g class="fl fl2">
                        <rect width="214" height="168" rx="18" fill="var(--surface)" stroke="var(--line)" stroke-width="1.5"/>
                        <rect width="214" height="7" rx="3.5" fill="var(--srv)"/>
                        <circle cx="42" cy="46" r="22" fill="var(--srv-t)"/>
                        <circle cx="42" cy="40" r="8" fill="var(--srv)"/>
                        <path d="M28 62c2-9 8-13 14-13s12 4 14 13z" fill="var(--srv)"/>
                        <rect x="76" y="32" width="100" height="10" rx="5" fill="var(--ink)" opacity=".85"/>
                        <g fill="#f2b233"><path id="st" d="M80 58l3.2 6.4 7.1 1-5.1 5 1.2 7-6.4-3.3-6.4 3.3 1.2-7-5.1-5 7.1-1z" transform="translate(-4 -2) scale(.9)"/><use href="#st" x="20"/><use href="#st" x="40"/><use href="#st" x="60"/><use href="#st" x="80"/></g>
                        <rect x="20" y="102" width="52" height="48" rx="10" fill="var(--srv-t)"/>
                        <rect x="80" y="102" width="52" height="48" rx="10" fill="var(--soft)"/>
                        <rect x="140" y="102" width="54" height="48" rx="10" fill="var(--srv-t)"/>
                        <path d="M28 142l14-18 10 11 8-8 12 15z" fill="var(--srv)" opacity=".55" transform="translate(-4 -4) scale(.8 .8) translate(5 22)"/>
                    </g></g>

                    <!-- Объявление -->
                    <g transform="translate(108 270) rotate(-2)"><g class="fl fl3">
                        <rect width="250" height="132" rx="18" fill="var(--surface)" stroke="var(--line)" stroke-width="1.5"/>
                        <rect width="250" height="7" rx="3.5" fill="var(--req)"/>
                        <rect x="20" y="28" width="132" height="10" rx="5" fill="var(--ink)" opacity=".85"/>
                        <rect x="20" y="50" width="196" height="7" rx="3.5" fill="var(--mut)" opacity=".25"/>
                        <rect x="20" y="66" width="160" height="7" rx="3.5" fill="var(--mut)" opacity=".25"/>
                        <rect x="20" y="92" width="88" height="26" rx="13" fill="var(--req-t)"/>
                        <text x="64" y="110" text-anchor="middle" font-family="Noto Sans,Segoe UI,Arial,sans-serif" font-size="14" font-weight="800" fill="var(--req)">3 500 ₽</text>
                        <rect x="122" y="92" width="108" height="26" rx="13" fill="var(--req)"/>
                        <text x="176" y="110" text-anchor="middle" font-family="Noto Sans,Segoe UI,Arial,sans-serif" font-size="12.5" font-weight="700" fill="var(--surface)">Написать</text>
                    </g></g>
                </svg>
            </div>
        </section>

        <section aria-labelledby="h-kinds">
            <div class="sec-h">
                <h2 id="h-kinds">Что будет на сайте</h2>
                <p>Вещи, техника, транспорт и услуги — от людей и магазинов рядом с вами.</p>
            </div>
            <div class="three">
                <article class="card c-vac">
                    <div class="ico"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3 13h18"/></svg></div>
                    <h3>Электроника</h3>
                    <p>Телефоны, ноутбуки, ТВ и фото.</p>
                    <ul><li>Фото и описание</li><li>Новое или б/у — видно сразу</li><li>Фильтры по цене и городу</li></ul>
                </article>
                <article class="card c-srv">
                    <div class="ico"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.6"/><path d="M5 20c.8-4 3.6-6 7-6s6.2 2 7 6"/><path d="M17.5 3.5l.7 1.4 1.5.2-1.1 1.1.3 1.5-1.4-.7-1.4.7.3-1.5-1.1-1.1 1.5-.2z" fill="currentColor" stroke="none"/></svg></div>
                    <h3>Для дома</h3>
                    <p>Мебель, техника, стройматериалы.</p>
                    <ul><li>Объявления частных лиц</li><li>Отметка «Есть доставка»</li><li>Чат с продавцом</li></ul>
                </article>
                <article class="card c-req">
                    <div class="ico"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="2.5"/><path d="M9 4.5h6M8.5 10h7M8.5 14h7M8.5 17.5h4"/></svg></div>
                    <h3>Транспорт</h3>
                    <p>Автомобили, мотоциклы, запчасти.</p>
                    <ul><li>Частные продавцы</li><li>Магазины с проверкой</li><li>Поиск по номеру объявления</li></ul>
                </article>
            </div>
        </section>

        <section class="how" aria-labelledby="h-how">
            <div class="sec-h" style="margin-inline:auto;text-align:center">
                <h2 id="h-how">Как это работает</h2>
                <p>Три шага.</p>
            </div>
            <div class="steps">
                <div class="step"><div class="n">1</div><h3>Зарегистрируйтесь</h3><p>Как частное лицо или магазин.</p></div>
                <div class="step"><div class="n">2</div><h3>Найдите или разместите</h3><p>Подайте объявление или найдите нужное. Сначала — в вашем городе.</p></div>
                <div class="step"><div class="n">3</div><h3>Договоритесь напрямую</h3><p>Обсудите встречу или доставку с продавцом в чате на сайте.</p></div>
            </div>
        </section>

        <section aria-labelledby="h-why">
            <div class="sec-h">
                <h2 id="h-why">Почему это удобно</h2>
            </div>
            <div class="why">
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5.5c0 4.4-2.9 7.6-7 9.5-4.1-1.9-7-5.1-7-9.5V6z"/><path d="M8.7 12l2.4 2.4 4.2-4.6"/></svg></div><div><h3>Модерация</h3><p>Проверяем магазины и объявления.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/></svg></div><div><h3>Ваш город первым</h3><p>Сначала то, что рядом.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg></div><div><h3>Без посредников</h3><p>Пишите продавцу напрямую в чате.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5l2.6 5.3 5.8.8-4.2 4.1 1 5.8L12 16.8 6.8 19.5l1-5.8L3.6 9.6l5.8-.8z"/></svg></div><div><h3>Телефон не публикуется</h3><p>Меньше спама и лишних звонков.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg></div><div><h3>Светлая и тёмная темы</h3><p>Удобно днём и вечером.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 5L5 19"/><circle cx="7" cy="7" r="2.6"/><circle cx="17" cy="17" r="2.6"/></svg></div><div><h3>Без комиссий</h3><p>Платите только за размещение.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4M9 15l2 2 4-4"/></svg></div><div><h3>Два объявления бесплатно</h3><p>Каждый месяц.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="9" width="18" height="11" rx="2"/><path d="M12 9v11M3 13h18M12 9C10 9 7.5 8 7.5 6.2 7.5 4.8 9 4.3 10 5c1 .7 2 2.5 2 4zM12 9c2 0 4.5-1 4.5-2.8 0-1.4-1.5-1.9-2.5-1.2-1 .7-2 2.500-2 4z"/></svg></div><div><h3>190 ₽ за объявление</h3><p>Сверх бесплатных, на 30 дней.</p></div></article>
                <article><div class="wi"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="2.5"/><path d="M9 4.5h6M9 14l2 2 4-4.500"/></svg></div><div><h3>Поиск бесплатно</h3><p>Смотреть объявления и писать — без оплаты.</p></div></article>
            </div>
        </section>

        <section style="padding-top:24px">
            <div class="end">
                <svg width="260" height="260" viewBox="0 0 100 100" style="right:-60px;top:-70px" aria-hidden="true"><circle cx="50" cy="50" r="48" fill="none" stroke="currentColor" stroke-width="6"/></svg>
                <svg width="180" height="180" viewBox="0 0 100 100" style="left:-50px;bottom:-60px" aria-hidden="true"><circle cx="50" cy="50" r="48" fill="currentColor"/></svg>
                <h2>Мы почти готовы</h2>
                <p>{{ $launch ?: 'Скоро запуск.' }} Загляните чуть позже.</p>
            </div>
        </section>
    </main>

    <footer>© {{ date('Y') }} мена.рф · Шрифт TD Afisha © <a style="color:inherit" href="https://tektovdmitry.ru/" target="_blank" rel="noopener">Tektov Dmitry</a></footer>
</div>
@if(empty(session('slj_visit')['js'] ?? null))
<script>try{fetch('{{ route('visit.ok') }}',{method:'POST',keepalive:true,credentials:'same-origin',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','X-Requested-With':'XMLHttpRequest'}})}catch(e){}</script>
@endif
</body>
</html>
