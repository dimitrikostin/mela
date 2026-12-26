"""Презентация площадки для компаний, исполнителей и заказчиков: HTML -> PDF (16:9). Скриншоты берутся из public/img/showcase (макеты на реальном CSS сайта).
Запуск: python3 tools/showcase/deck.py [выходной.pdf]"""
import pathlib, sys, base64
from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).resolve().parents[2]
IMG = ROOT / 'public/img/showcase'
OUT = pathlib.Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / 'public/files/slonj-presentation.pdf'
OUT.parent.mkdir(parents=True, exist_ok=True)

def img(name):
    return 'data:image/jpeg;base64,' + base64.b64encode((IMG / f'{name}.jpg').read_bytes()).decode()

V, S, R = '#6d4bd8', '#178f66', '#d9680f'
INK, MUTED, BG = '#241c3b', '#6b6584', '#f7f6fb'

# ---- данные для анализа (цены из BillingSeeder) ----
per_vac = [  # название, цена за вакансию, цвет
    ('Разовая, 1 вакансия', 690, '#b9a9ee'),
    ('Пакет 5 вакансий', 598, '#b9a9ee'),
    ('Старт, помесячно', 498, V),
    ('Бизнес, помесячно', 333, V),
    ('Про, помесячно', 300, V),
    ('Старт, за год', 383, S),
    ('Бизнес, за год', 277, S),
    ('Про, за год', 233, S),
]
def bars():
    mx = 700; rows = ''
    for i, (n, v, c) in enumerate(per_vac):
        y = 14 + i * 44
        rows += f'<text x="0" y="{y+19}" font-size="15" fill="{INK}">{n}</text>'
        rows += f'<rect x="210" y="{y}" width="{v/mx*520:.0f}" height="26" rx="6" fill="{c}"/>'
        rows += f'<text x="{210+v/mx*520+10:.0f}" y="{y+19}" font-size="15" font-weight="700" fill="{INK}">{v} ₽</text>'
    return f'<svg viewBox="0 0 860 372" width="690" height="299" font-family="Inter">{rows}</svg>'

CSS = f'''
@page {{ size: 1280px 720px; margin: 0 }}
* {{ box-sizing: border-box }}
body {{ margin: 0; font-family: "Inter", sans-serif; color: {INK}; -webkit-print-color-adjust: exact; print-color-adjust: exact }}
.s {{ width: 1280px; height: 720px; position: relative; overflow: hidden; page-break-after: always; background: {BG}; padding: 64px 72px }}
h1, h2 {{ font-family: "Inter Display", "Inter", sans-serif; letter-spacing: -.02em; margin: 0 }}
h2 {{ font-size: 42px; line-height: 1.12; font-weight: 700; max-width: 760px }}
p {{ margin: 0 }}
.lead {{ font-size: 21px; line-height: 1.5; color: {MUTED}; max-width: 560px; margin-top: 18px }}
.brand {{ font-family: "Inter Display"; font-weight: 800; letter-spacing: -.03em }}
.brand i {{ font-style: normal; color: {V} }}
.foot {{ position: absolute; left: 72px; bottom: 28px; font-size: 13px; color: {MUTED} }}
.foot b {{ color: {INK} }}
.pg {{ position: absolute; right: 72px; bottom: 28px; font-size: 13px; color: {MUTED} }}
.shot {{ position: absolute; border-radius: 14px; box-shadow: 0 18px 50px rgba(60,30,140,.22), 0 2px 6px rgba(60,30,140,.12); border: 1px solid #ddd5f3; background: #fff }}
.dots {{ display: flex; gap: 10px }} .dots i {{ width: 14px; height: 14px; border-radius: 50% }}
.cols {{ display: grid; gap: 28px }}
.card {{ background: #fff; border: 1px solid #e3ddf3; border-radius: 14px; padding: 14px 22px }}
.card h3 {{ margin: 0 0 6px; font-size: 20px; font-family: "Inter Display" }}
.card p {{ font-size: 16px; line-height: 1.5; color: {MUTED} }}
.num {{ font-family: "Inter Display"; font-weight: 800; font-size: 44px; letter-spacing: -.03em; line-height: 1 }}
table {{ border-collapse: collapse; width: 100% }}
th {{ text-align: left; font-size: 14px; color: {MUTED}; font-weight: 600; padding: 10px 14px; border-bottom: 2px solid #ddd5f3 }}
td {{ padding: 13px 14px; border-bottom: 1px solid #e8e3f6; font-size: 18px }}
td.r, th.r {{ text-align: right }}
.tag {{ display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 13px; font-weight: 700 }}
'''

def foot(n, total):
    return f'<div class="foot"><b>slonj.ru</b> · работа, услуги и заказы в одном месте</div><div class="pg">{n} / {total}</div>'

slides = []
TOTAL = 12
def sec(inner, n, bg=None):
    st = f' style="background:{bg}"' if bg else ''
    return f'<section class="s"{st}>{inner}{foot(n, TOTAL)}</section>'
def bullets(items, color=V, mark='✓'):
    return ''.join(f'<li style="display:flex;gap:12px;margin-bottom:12px"><span style="color:{color};font-weight:800">{mark}</span><span>{t}</span></li>' for t in items)

# 1. Обложка
slides.append(f"""<section class="s" style="background:{INK};color:#fff;padding:0">
<div style="position:absolute;left:72px;top:64px" class="brand"><span style="font-size:34px">slonj<i style="color:#a996f0">.ru</i></span></div>
<div style="position:absolute;left:72px;top:210px;max-width:700px"><h1 style="font-size:66px;line-height:1.05;font-weight:800">Работа, услуги и заказы на одной площадке</h1>
<p style="font-size:23px;line-height:1.5;color:#c9c2e6;margin-top:24px;max-width:600px">Вакансии компаний, каталог исполнителей и заявки заказчиков. Без комиссий: вы платите только за размещение.</p></div>
<div class="dots" style="position:absolute;left:72px;bottom:70px"><i style="background:#a996f0"></i><i style="background:#4cc29a"></i><i style="background:#f0a05a"></i><span style="color:#a79fc9;font-size:15px;margin-left:8px">вакансии · услуги · заявки</span></div>
<img class="shot" src="{img('catalog')}" style="left:820px;top:110px;width:520px;transform:rotate(-3deg);border-color:#4a3f78">
<img class="shot" src="{img('home')}" style="left:760px;top:370px;width:520px;transform:rotate(2deg);border-color:#4a3f78">
</section>""")

# 2. Идея
people = [(V,'Компании','Размещают вакансии и получают отклики на свой сайт.'),(S,'Исполнители','Показывают услуги, фото работ и отзывы, откликаются на заявки.'),(R,'Заказчики','Находят мастера в каталоге или описывают задачу в заявке.')]
cards = ''.join(f'<div class="card" style="border-left:6px solid {c}"><h3 style="color:{c}">{t}</h3><p>{d}</p></div>' for c,t,d in people)
slides.append(sec(f"""<h2>Один сайт вместо трёх</h2>
<p class="lead" style="max-width:520px">Работа, услуги и разовые заказы рядом: человек зашёл за одним, а нашёл всё остальное. Один аккаунт, один чат, один кабинет.</p>
<div class="cols" style="position:absolute;left:72px;top:330px;width:540px;gap:12px;grid-template-columns:1fr">{cards}</div>
<img class="shot" src="{img('home')}" style="left:690px;top:100px;width:520px">""", 2))

# 3. Модель
do = ['Даём место для объявлений: вакансий, услуг и заявок','Проверяем публикации на соответствие правилам','Даём чат, статистику, отзывы и уведомления','Следим за безопасностью аккаунтов и данных']
dont = ['Не берём процент за найденных сотрудников','Не берём комиссию с выполненных заказов','Не участвуем в найме: отклик ведёт на сайт работодателя','Не принимаем оплату за работу и не отвечаем за качество услуг и заявок']
slides.append(sec(f"""<h2>Никаких комиссий: платите только за размещение</h2>
<p class="lead" style="max-width:860px">Мы не посредник в сделке. Площадка даёт место, где работодатели, исполнители и заказчики находят друг друга и договариваются напрямую.</p>
<div style="position:absolute;left:72px;top:290px;width:540px;background:#fff;border:1px solid #e3ddf3;border-top:5px solid {S};border-radius:6px;padding:22px 26px">
<h3 style="margin:0 0 14px;font-family:'Inter Display';font-size:22px;color:{S}">Что делает сайт</h3><ul style="margin:0;padding:0;list-style:none;font-size:17px;line-height:1.45">{bullets(do,S)}</ul></div>
<div style="position:absolute;left:668px;top:290px;width:540px;background:#fff;border:1px solid #e3ddf3;border-top:5px solid {R};border-radius:6px;padding:22px 26px">
<h3 style="margin:0 0 14px;font-family:'Inter Display';font-size:22px;color:{R}">Чего сайт не делает</h3><ul style="margin:0;padding:0;list-style:none;font-size:17px;line-height:1.45">{bullets(dont,R,'×')}</ul></div>""", 3))

# 4. Компании
slides.append(sec(f"""<h2 style="color:{V};font-size:36px;max-width:540px">Компаниям: вакансии и понятная статистика</h2>
<p class="lead" style="max-width:500px">Разместите вакансию и получайте кандидатов на свой сайт или форму. Найм остаётся полностью у вас.</p>
<ul style="position:absolute;left:72px;top:350px;width:540px;margin:0;padding:0;list-style:none;font-size:18px;line-height:1.4">{bullets(['Две публикации бесплатно после проверки компании, затем разовые пакеты и подписки','Отклик ведёт на ваш сайт: мы не участвуем в найме и не берём процент','Просмотры и переходы по каждой вакансии и по дням','Приоритет: поднимайте важную вакансию выше остальных'],V)}</ul>
<img class="shot" src="{img('stats')}" style="left:660px;top:90px;width:560px">""", 4))

# 5. Исполнители
slides.append(sec(f"""<h2 style="color:{S};font-size:36px;max-width:540px">Исполнителям: клиенты находят вас сами</h2>
<p class="lead" style="max-width:500px">Профиль, услуги, фото работ и отзывы. Заказчики пишут в чат, а вы отвечаете и откликаетесь на заявки.</p>
<ul style="position:absolute;left:72px;top:350px;width:540px;margin:0;padding:0;list-style:none;font-size:18px;line-height:1.4">{bullets(['Регистрация и профиль бесплатны, услуга от 590 ₽ в месяц','Нет комиссии с заказов: цену и оплату обсуждаете с заказчиком','Телефон показываете сами, когда решите','Отзывы только по подтверждённым заказам'],S)}</ul>
<img class="shot" src="{img('catalog')}" style="left:660px;top:90px;width:560px">""", 5))

# 6. Заказчики
slides.append(sec(f"""<h2 style="color:{R};font-size:36px;max-width:540px">Заказчикам: найти исполнителя или оставить заявку</h2>
<p class="lead" style="max-width:500px">Выберите мастера в каталоге или опишите задачу, и исполнители откликнутся сами. Всё бесплатно.</p>
<ul style="position:absolute;left:72px;top:350px;width:540px;margin:0;padding:0;list-style:none;font-size:18px;line-height:1.4">{bullets(['Ищите по отзывам, фото работ, городу и цене','Приложите свою заявку прямо в чате: исполнителю не нужно её искать','Ссылки в чате блокируются, на нарушителя можно пожаловаться','Подтверждайте заказ и оставляйте отзыв'],R)}</ul>
<img class="shot" src="{img('chat')}" style="left:660px;top:90px;width:560px">""", 6))

# 7. Путь пользователя
steps = [('Регистрация','Физическое лицо или компания, подтверждение почты и вход с кодом на e-mail.'),('Профиль','Исполнитель и компания проходят короткую проверку, заказчику она не нужна.'),('Публикация','Вакансия, услуга или заявка. Черновик можно закончить позже.'),('Контакты','Отклики и сообщения приходят в кабинет и на почту.')]
cards=''.join(f'<div class="card"><div class="num" style="color:{V}">{i+1}</div><h3 style="margin-top:14px">{t}</h3><p>{d}</p></div>' for i,(t,d) in enumerate(steps))
slides.append(sec(f"""<h2>Старт занимает несколько минут</h2>
<p class="lead" style="max-width:700px">Четыре шага, одинаковых для всех трёх ролей. Дальше вы сами решаете, как договариваться и работать.</p>
<div class="cols" style="grid-template-columns:repeat(4,1fr);position:absolute;left:72px;right:72px;top:300px">{cards}</div>""", 7))

# 8. Тарифы
slides.append(sec(f"""<h2>Тарифы: только размещение, без процентов</h2>
<p class="lead" style="max-width:900px">Заказчикам бесплатно. Исполнители платят за размещение услуг, компании за размещение вакансий.</p>
<div style="position:absolute;left:72px;top:270px;width:560px"><div style="font-size:15px;font-weight:700;color:{V};margin-bottom:6px">Компании: вакансии</div><table>
<thead><tr><th>Тариф</th><th>Публикаций</th><th class="r">Цена</th></tr></thead><tbody>
<tr><td>Разовая вакансия</td><td>1</td><td class="r"><b>690 ₽</b></td></tr>
<tr><td>Пакет</td><td>5</td><td class="r"><b>2 990 ₽</b></td></tr>
<tr><td>Старт</td><td>5 в месяц</td><td class="r"><b>2 490 ₽/мес</b></td></tr>
<tr><td>Бизнес</td><td>15 в месяц</td><td class="r"><b>4 990 ₽/мес</b></td></tr>
<tr><td>Про</td><td>50 в месяц</td><td class="r"><b>14 990 ₽/мес</b></td></tr></tbody></table>
<p style="margin-top:12px;font-size:14px;color:{MUTED}">Вакансия размещается на 21 день. Приоритет: 499 ₽ за сутки. Годовая оплата дешевле.</p></div>
<div style="position:absolute;left:690px;top:270px;width:518px"><div style="font-size:15px;font-weight:700;color:{S};margin-bottom:6px">Исполнители: услуги</div><table>
<thead><tr><th>Срок размещения</th><th class="r">За услугу</th></tr></thead><tbody>
<tr><td>1 месяц</td><td class="r"><b>590 ₽</b></td></tr>
<tr><td>3 месяца <span class="tag" style="background:#e1f4ec;color:{S}">−10%</span></td><td class="r"><b>1 593 ₽</b></td></tr>
<tr><td>6 месяцев <span class="tag" style="background:#e1f4ec;color:{S}">−20%</span></td><td class="r"><b>2 832 ₽</b></td></tr></tbody></table>
<div style="margin-top:18px;background:#fff;border:1px solid #e3ddf3;border-left:5px solid {R};border-radius:6px;padding:14px 18px;font-size:16px;line-height:1.5"><b style="color:{R}">Заказчикам: 0 ₽.</b> Поиск исполнителей, заявки и чат бесплатны.</div></div>""", 8))

# 9. Анализ
slides.append(sec(f"""<h2>Сколько стоит одна вакансия</h2>
<p class="lead" style="max-width:380px">Чем больше вакансий, тем дешевле каждая. Годовая оплата снижает цену ещё на 17–23 % по сравнению с помесячной.</p>
<div style="position:absolute;left:72px;top:400px;max-width:380px">
<p style="font-size:16px;line-height:1.55;color:{INK}"><b>Пример.</b> Нужно закрывать 5 вакансий в месяц. Разово это 3 450 ₽, пакетом 2 990 ₽, подпиской «Старт» 2 490 ₽. За год подписка выходит на 22 990 ₽ вместо 29 880 ₽: экономия 6 890 ₽. И никаких процентов с найма.</p></div>
<div style="position:absolute;left:520px;top:130px"><div style="font-size:15px;color:{MUTED};margin:0 0 12px 0">Средняя цена одной публикации, ₽</div>{bars()}
<div style="display:flex;gap:22px;font-size:14px;color:{MUTED};margin-top:6px"><span><i style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#b9a9ee;margin-right:6px"></i>разовые</span><span><i style="display:inline-block;width:12px;height:12px;border-radius:3px;background:{V};margin-right:6px"></i>подписка, месяц</span><span><i style="display:inline-block;width:12px;height:12px;border-radius:3px;background:{S};margin-right:6px"></i>подписка, год</span></div></div>""", 9))

# 10. Приоритет
slides.append(sec(f"""<h2>Приоритет там, где он нужен</h2>
<p class="lead" style="max-width:520px">Важную вакансию можно поднять выше остальных на выбранное число суток: вы платите только за дни, которые используете. Неиспользованные дни не сгорают.</p>
<ul style="position:absolute;left:72px;top:380px;margin:0;padding:0;list-style:none;font-size:18px;line-height:1.9;color:{INK}">
<li>★ Отметка на вакансии и место выше обычных</li><li>Оплата через платёжный сервис, чек на почту</li><li>Остановка и повторное включение без потери дней</li></ul>
<img class="shot" src="{img('billing')}" style="left:680px;top:80px;width:540px">""", 10))

# 11. Правила и безопасность
trust=[('Площадка размещения','Сделки, найм и расчёты проходят между сторонами напрямую. Мы не гарантируем качество услуг и достоверность объявлений.'),('Проверка публикаций','Компании сверяются по ИНН, вакансии, услуги и профили проходят модерацию.'),('Безопасная переписка','Ссылки блокируются, фото хранятся в закрытом доступе, на пользователя можно пожаловаться.'),('Данные в безопасности','Вход с кодом на почту, журнал доступа и соблюдение 152-ФЗ. Данные не передаются за границу.')]
cards=''.join(f'<div class="card"><h3>{t}</h3><p>{d}</p></div>' for t,d in trust)
slides.append(sec(f"""<h2>Честные правила для всех сторон</h2>
<p class="lead" style="max-width:700px">Мы объясняем это ещё при регистрации, чтобы у людей не было неверных ожиданий.</p>
<div class="cols" style="grid-template-columns:repeat(2,1fr);position:absolute;left:72px;right:72px;top:290px;gap:18px">{cards}</div>""", 11))

# 12. Старт
slides.append(f"""<section class="s" style="background:{INK};color:#fff">
<h2 style="color:#fff;font-size:54px;max-width:900px">Начните с того, что нужно именно вам</h2>
<div style="position:absolute;left:72px;top:290px;display:grid;grid-template-columns:repeat(3,1fr);gap:20px;width:1136px">
<div style="background:#2f2550;border-top:5px solid #a996f0;border-radius:6px;padding:22px 24px"><div style="font-size:24px;font-weight:700;font-family:'Inter Display'">Компания</div><p style="margin-top:10px;font-size:17px;line-height:1.5;color:#c9c2e6">Зарегистрируйтесь и разместите первую вакансию: две публикации бесплатны после проверки.</p></div>
<div style="background:#2f2550;border-top:5px solid #4cc29a;border-radius:6px;padding:22px 24px"><div style="font-size:24px;font-weight:700;font-family:'Inter Display'">Исполнитель</div><p style="margin-top:10px;font-size:17px;line-height:1.5;color:#c9c2e6">Заполните профиль и опубликуйте услугу. Комиссии с заказов нет.</p></div>
<div style="background:#2f2550;border-top:5px solid #f0a05a;border-radius:6px;padding:22px 24px"><div style="font-size:24px;font-weight:700;font-family:'Inter Display'">Заказчик</div><p style="margin-top:10px;font-size:17px;line-height:1.5;color:#c9c2e6">Найдите мастера или оставьте заявку. Это бесплатно.</p></div></div>
<div style="position:absolute;left:72px;bottom:70px;background:{V};color:#fff;padding:18px 32px;border-radius:8px;font-size:24px;font-weight:700">slonj.ru</div>
<div class="dots" style="position:absolute;right:72px;bottom:84px"><i style="background:#a996f0"></i><i style="background:#4cc29a"></i><i style="background:#f0a05a"></i></div>
</section>""")

html = f'<!doctype html><html lang="ru"><head><meta charset="utf-8"><style>{CSS}</style></head><body>{"".join(slides)}</body></html>'
tmp = pathlib.Path('/tmp/slonj-showcase/deck.html'); tmp.parent.mkdir(exist_ok=True); tmp.write_text(html, encoding='utf-8')
with sync_playwright() as p:
    b = p.chromium.launch(); pg = b.new_page(viewport={'width': 1280, 'height': 720})
    pg.goto(tmp.as_uri()); pg.wait_for_timeout(400)
    pg.pdf(path=str(OUT), width='1280px', height='720px', print_background=True)
    b.close()
print(OUT)
