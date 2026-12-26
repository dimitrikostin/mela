"""Статические макеты экранов сайта на реальном CSS (public/css/app.css). Данные демонстрационные.
Запуск: python3 tools/showcase/mock_pages.py  -> public/img/showcase/*.jpg (нужен playwright)."""
import math, pathlib, random
from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).resolve().parents[2]
CSS = (ROOT / 'public/css/app.css').as_uri()
OUT = ROOT / 'public/img/showcase'
TMP = pathlib.Path('/tmp/slonj-showcase'); TMP.mkdir(exist_ok=True)

def page(body, theme='day'):
    return f'''<!doctype html><html lang="ru" data-theme="{theme}" data-mode="light"><head><meta charset="utf-8">
<link rel="stylesheet" href="{CSS}"></head><body>
<header class="header"><div class="container header-in">
 <a class="brand" href="#">slonj<span>.ru</span></a>
 <nav class="nav nav-main"><a class="nav-home" href="#">Главная</a><a class="navbtn navbtn-vac" href="#">Вакансии</a><a class="navbtn navbtn-srv" href="#">Услуги</a><a class="navbtn navbtn-req" href="#">Заявки</a></nav>
 <span class="header-sp"></span>
 <nav class="nav nav-acc"><a href="#">Кабинет компании</a><a href="#">Выйти</a></nav>
 <a class="btn btn-primary btn-sm header-cta" href="#">Разместить</a></div></header>
<main class="container main">{body}</main></body></html>'''

def subnav(active):
    items = [('Обзор','dashboard'),('Вакансии','vacancies'),('Заказы','orders'),('Сообщения','chats'),('Статистика','stats'),('Уведомления','n'),('Тарифы','billing'),('Поддержка','support'),('Компания','company')]
    links = ''.join(f'<a href="#" class="{"on" if k==active else ""}">{t}</a>' for t,k in items)
    return f'<div class="subnav-wrap"><nav class="subnav">{links}</nav></div>'

def ad(price, title, sub, tags, when='', star=False, thumb='', noimg=False):
    t = ''.join(f'<i>{x}</i>' for x in tags) + ('<i class="ad-star">★</i>' if star else '')
    th = f'<span class="ad-thumb"><span class="ad-ph">{thumb}</span></span>' if not noimg else ''
    return f'<a class="ad {"ad-noimg" if noimg else ""}" href="#">{th}<span class="ad-body"><span class="ad-price">{price}</span><b class="ad-title">{title}</b><span class="ad-sub">{sub}</span><span class="ad-tags">{t}</span><span class="ad-when">{when}</span></span></a>'

def home():
    h = lambda c,t,p,n,l,b,l2: f'<article class="hcard {c}"><h2>{t}</h2><p>{p}</p><p class="hc-pick">Выбирайте из <b>{n}</b> {l}</p><div class="hc-act"><a class="btn btn-sm btn-vac" href="#">{b} →</a><a class="hc-link" href="#">{l2}</a></div></article>'
    req = ''.join([
        ad('до 5 000 ₽','Починить принтер в офисе','Ремонт техники',['Москва','откликов: 3'],'1 час назад',noimg=True),
        ad('15 000 ₽','Нужен логотип для кофейни','Дизайн',['Удалённо','откликов: 7'],'сегодня',noimg=True),
        ad('по договорённости','Перевод договора на английский','Переводы',['Удалённо','откликов: 2'],'вчера',noimg=True),
        ad('до 8 000 ₽','Установить кондиционер','Строительство и ремонт',['Подмосковье','откликов: 4'],'вчера',noimg=True),
        ad('3 500 ₽','Собрать шкаф-купе','Мебель',['Москва','откликов: 5'],'2 дня назад',noimg=True)])
    return f'''<section class="hero home-hero"><h1>Работа, услуги и заказы</h1>
<form class="home-search tabsearch"><div class="tabs2"><label><input type="radio" name="t"><span>Вакансии</span></label><label><input type="radio" name="t" checked><span>Услуги</span></label><label><input type="radio" name="t"><span>Заявки</span></label></div>
<div class="trow"><input type="search" placeholder="Например: ремонт ванной, копирайтер, настройка компьютера"><button type="button" class="btn btn-primary">Найти</button></div></form></section>
<section class="hcards">{h("hc-vac","Вакансии","Работа в компаниях в удобном для вас формате. Отклик оформляется на сайте работодателя.","1 789","вакансий","Все вакансии","Разместить вакансию")}{h("hc-srv","Услуги","<b>Исполнители</b>: мастера, специалисты и компании. Выбирайте по отзывам и фото работ, пишите в чат.","284","услуг","Весь каталог","Предложить услугу")}{h("hc-req","Заявки","<b>Разовые задачи</b> от заказчиков. Исполнители откликаются сами.","56","заявок","Вся доска","Разместить заявку")}</section>
<section class="hrow hr-req"><div class="hrow-head"><h2>Последние заявки</h2><a href="#">Вся доска →</a></div><div class="hgrid">{req}</div></section>'''

def catalog():
    row = lambda t,who,rate,price,tags,l: f'<div class="vrow"><div class="avatar">{l}</div><div class="vrow-main"><div class="vrow-top"><h3 class="vrow-title">{t}</h3></div><div class="vrow-company">{who} <span class="loc">· {rate}</span></div><div class="ad-tags">{"".join(f"<i>{x}</i>" for x in tags)}</div></div><div class="vrow-side"><p class="salary">{price}</p><span class="btn btn-primary btn-sm">Написать</span></div></div>'
    items = ''.join([row('Ремонт и настройка компьютеров','Алексей К.','★ 4,9 (32)','от 1 500 ₽',['Москва','Ремонт техники'],'А'),row('Копирайтер: тексты для сайтов','Марина В.','★ 5,0 (14)','от 800 ₽ за страницу',['Удалённо','Тексты'],'М'),row('Электрик: проводка, розетки, щитки','Сергей П.','★ 4,8 (21)','от 3 000 ₽',['Москва','Электрика'],'С'),row('Логотип и фирменный стиль','Студия «Линия»','★ 4,9 (9)','от 2 500 ₽',['Удалённо','Дизайн'],'Л')])
    side = '<aside class="sidebar"><div class="side-card"><h3>Категории</h3><ul class="flist"><li><button class="on">Все категории <span class="cnt">284</span></button></li><li><button>Ремонт техники <span class="cnt">41</span></button></li><li><button>Строительство и ремонт <span class="cnt">67</span></button></li><li><button>Дизайн <span class="cnt">29</span></button></li><li><button>Тексты и переводы <span class="cnt">33</span></button></li></ul></div><div class="side-card"><h3>Где искать</h3><ul class="flist"><li><button class="on">Рядом</button></li><li><button>Вся Россия</button></li></ul></div></aside>'
    return f'<section class="hero"><h1>Каталог услуг</h1><div class="searchbar"><input class="input" placeholder="Что нужно сделать?"><button class="btn btn-primary">Найти</button></div></section><div class="layout">{side}<section><div class="res-head"><h2>284 услуги</h2></div><div class="vlist">{items}</div></section></div>'

def chat():
    return '''<section class="hero"><h1>Сообщения</h1></section>
<div class="card" style="max-width:760px"><h3 style="margin:0 0 12px">Алексей К. · Ремонт и настройка компьютеров</h3><div class="chat" style="height:auto">
<div class="msg mine"><div class="msg-who">Вы</div>Здравствуйте! Нужно починить принтер в офисе. Задача в заявке.<a class="msg-req" href="#"><span class="muted small">Заявка заказчика</span><b>Починить принтер в офисе</b><span class="small">до 5 000 ₽ · открыть →</span></a><time>08.11.2026 12:04</time></div>
<div class="msg"><div class="msg-who">Алексей К.</div>Добрый день, посмотрел заявку. Могу приехать завтра после 14:00. Что за модель принтера?<time>08.11.2026 12:11</time></div>
<div class="msg mine"><div class="msg-who">Вы</div>HP LaserJet, перестал забирать бумагу. Подойдёт.<time>08.11.2026 12:14</time></div></div>
<div class="alert alert-info small" style="margin-top:14px"><b>Будьте осторожны.</b> Ссылки в сообщениях запрещены, а заказ и оплату вы обсуждаете напрямую с исполнителем.</div></div>'''

def stats():
    random.seed(7)
    days = 30; views=[]; clicks=[]
    for i in range(days):
        base = 38 + 22*math.sin(i/4.2) + i*1.4 + random.randint(-8,10)
        v = max(6,int(base)); views.append(v); clicks.append(max(1,int(v*random.uniform(.12,.22))))
    mx = 100
    cols=''.join(f'<div class="acol"><div class="ab ab1" style="height:{round(v/mx*100)}%"></div><div class="ab ab2" style="height:{round(c/mx*100)}%"></div></div>' for v,c in zip(views,clicks))
    labels=''.join(f'<span>{(i+1):02d}.10</span>' if i%3==0 else '<span></span>' for i in range(days))
    tv, tc = sum(views), sum(clicks)
    rows=[('Менеджер по продажам','Опубликована','612','118','19%'),('Backend-разработчик (PHP)','Опубликована','488','74','15%'),('Маркетолог-аналитик','Опубликована','301','39','13%'),('Бухгалтер на первичку','Завершена','217','21','10%')]
    tr=''.join(f'<tr><td><a href="#">{a}</a></td><td><span class="badge {"badge-ok" if b=="Опубликована" else ""}">{b}</span></td><td>{c}</td><td>{d}</td><td>{e}</td></tr>' for a,b,c,d,e in rows)
    return f'''{subnav("stats")}<div class="between"><h1>Статистика</h1><select class="input" style="width:260px"><option>Все вакансии</option></select></div>
<div class="grid grid-2" style="margin:18px 0"><div class="card stat"><b>{tv:,}</b><span>просмотров (все вакансии)</span></div><div class="card stat"><b>{tc}</b><span>переходов к работодателю</span></div></div>
<div class="card" style="margin-bottom:18px"><div class="between" style="margin-bottom:10px"><h3 style="margin:0">Все вакансии · по дням</h3><div class="legend"><span><i class="lg lg1"></i>Просмотры</span><span><i class="lg lg2"></i>Переходы к работодателю</span></div></div>
<div class="chartbox"><div class="ay"><span>100</span><span>50</span><span>0</span></div><div class="chartplot"><div class="achart">{cols}</div><div class="alabels">{labels}</div></div></div></div>
<div class="card table-wrap"><h3>По вакансиям</h3><table><thead><tr><th>Вакансия</th><th>Статус</th><th>Просмотры</th><th>Переходы</th><th>CTR</th></tr></thead><tbody>{tr}</tbody></table></div>'''.replace(f'{tv:,}', f'{tv:,}'.replace(',', ' '))

def billing():
    plan = lambda n,sub,price,per,btn='Подключить': f'<div class="card plan"><div><h3>{n}</h3><p class="muted small">{sub}</p></div><div><div class="price">{price}<small> {per}</small></div></div><button type="button" class="btn btn-primary">{btn}</button></div>'
    return f'''{subnav("billing")}<h1>Тарифы и оплата</h1>
<div class="grid grid-3" style="margin-bottom:26px"><div class="card"><h3>Доступно публикаций</h3><p class="stat"><b style="text-align:left">3</b></p><p class="muted small">Одна публикация — одна вакансия на 21 день.</p></div><div class="card"><h3>Дни приоритета</h3><p class="stat"><b style="text-align:left">0</b></p><p class="muted small">Приоритет поднимает вакансию выше обычных.</p></div><div class="card"><h3>Подписка</h3><p><b>Бизнес</b></p><p class="muted small">Действует до 28.11.2026. Автопродление включено.</p></div></div>
<h2>Подписки</h2><div class="grid grid-3">{plan("Старт","5 публикаций в месяц","2 490 ₽","/ мес")}{plan("Бизнес","15 публикаций в месяц","4 990 ₽","/ мес","Продлить")}{plan("Про","50 публикаций в месяц","14 990 ₽","/ мес")}</div>
<h2 style="margin-top:26px">Разовые пакеты</h2><div class="grid grid-2">{plan("Разовая: 1 вакансия","1 публикация","690 ₽","","Купить")}{plan("Разовая: 5 вакансий","5 публикаций, 598 ₽ за вакансию","2 990 ₽","","Купить")}</div>'''

if __name__ == '__main__':
    shots = {'home': home(), 'catalog': catalog(), 'chat': chat(), 'stats': stats(), 'billing': billing()}
    with sync_playwright() as p:
        b = p.chromium.launch()
        pg = b.new_page(viewport={'width': 1440, 'height': 900}, device_scale_factor=1.5)
        for name, body in shots.items():
            f = TMP / f'{name}.html'; f.write_text(page(body), encoding='utf-8')
            pg.goto(f.as_uri()); pg.wait_for_timeout(200)
            pg.screenshot(path=str(OUT / f'{name}.jpg'), type='jpeg', quality=88, clip={'x': 0, 'y': 0, 'width': 1440, 'height': 900})
            print('ok', name)
        b.close()
