#!/usr/bin/env python3
"""Собирает PDF-документы сайта из текстов docs/legal/*.txt и реквизитов docs/legal/operator.json.

Запуск из корня проекта:  python3 tools/build_legal_pdfs.py
Нужны пакеты: reportlab и шрифт DejaVu Sans (apt install fonts-dejavu-core).
Значения в квадратных скобках в operator.json подсвечиваются в PDF: замените их своими и пересоберите.
"""
import json
import sys, re, sys
from pathlib import Path
from xml.sax.saxutils import escape
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.lib import colors
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import BaseDocTemplate, Frame, PageTemplate, Paragraph, Spacer, ListFlowable, ListItem

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / 'docs' / 'legal'
OUT = ROOT / 'public' / 'docs'

FILES = {
    'privacy.txt': 'privacy-policy.pdf', 'terms.txt': 'terms.pdf', 'consent.txt': 'personal-data-consent.pdf',
    'distribution.txt': 'distribution-consent.pdf', 'cookies.txt': 'cookies-policy.pdf',
    'executor-offer.txt': 'executor-offer.pdf', 'employer-offer.txt': 'employer-offer.pdf',
    'reviews.txt': 'reviews-policy.pdf', 'listing-rules.txt': 'listing-rules.pdf',
    'safety.txt': 'safety-rules.pdf', 'recommendations.txt': 'recommendations.pdf', 'refund.txt': 'refund-policy.pdf', 'mailing.txt': 'mailing-consent.pdf',
}

for name, path in (('DV', 'DejaVuSans.ttf'), ('DV-B', 'DejaVuSans-Bold.ttf')):
    for d in ('/usr/share/fonts/truetype/dejavu/', '/usr/share/fonts/dejavu/', '/Library/Fonts/'):
        if (Path(d) / path).exists():
            pdfmetrics.registerFont(TTFont(name, str(Path(d) / path)))
            break
    else:
        sys.exit('Не найден шрифт ' + path)
pdfmetrics.registerFontFamily('DV', normal='DV', bold='DV-B', italic='DV', boldItalic='DV-B')

OP = json.loads((SRC / 'operator.json').read_text(encoding='utf-8'))

# Пока номера в реестре нет (в RKN_NUMBER пусто или осталась заготовка в скобках), в политику попадает формулировка про направленное уведомление.
_rkn = OP.get('RKN_NUMBER', '').strip()
if _rkn and not _rkn.startswith('['):
    OP['RKN_STATUS'] = f'Оператор внесён в реестр операторов персональных данных Роскомнадзора (регистрационный номер {_rkn}).'
elif OP.get('RKN_SENT', '').strip() and not OP['RKN_SENT'].startswith('['):
    # RKN_SENT — дата отправки уведомления, например «3 декабря 2026 г.»; RKN_SENT_NO — номер заявления на портале (необязательно)
    _no = str(OP.get('RKN_SENT_NO', '')).strip()
    _no = f' (заявление № {_no})' if _no and not _no.startswith('[') else ''
    OP['RKN_STATUS'] = (f'Уведомление об обработке персональных данных направлено в Роскомнадзор {OP["RKN_SENT"].strip()}{_no}; '
                        'регистрационный номер будет указан здесь после внесения Оператора в реестр.')
else:
    OP['RKN_STATUS'] = ('Оператор направляет в Роскомнадзор уведомление об обработке персональных данных; '
                        'регистрационный номер будет указан здесь после внесения Оператора в реестр.')

H1 = ParagraphStyle('h1', fontName='DV-B', fontSize=16, leading=21, spaceAfter=4, textColor=colors.HexColor('#111111'))
SUB = ParagraphStyle('sub', fontName='DV', fontSize=9.5, leading=13, spaceAfter=10, textColor=colors.HexColor('#555555'))
H2 = ParagraphStyle('h2', keepWithNext=1, fontName='DV-B', fontSize=11.5, leading=15, spaceBefore=12, spaceAfter=4)
P = ParagraphStyle('p', fontName='DV', fontSize=9.5, leading=14, spaceAfter=5, alignment=4)
LI = ParagraphStyle('li', parent=P, spaceAfter=2, alignment=0)


MISSING = set()


def fmt(text):
    def rep(m):
        v0 = str(OP.get(m.group(1), '')).strip()
        if v0 == '' or v0.startswith('[') or re.search(r'\b(TODO|XXX|TBD)\b', v0, re.I):
            MISSING.add(m.group(1))
        v = OP.get(m.group(1), m.group(0))
        s = escape(v)
        return f'<font backColor="#fff3a3">{s}</font>' if v.startswith('[') else s
    parts = re.split(r'(\{\{[A-Z_]+\}\})', text)
    return ''.join(rep(re.match(r'\{\{([A-Z_]+)\}\}', p)) if p.startswith('{{') else escape(p) for p in parts)


def parse(path):
    title, sub, flow, bullets = '', '', [], []

    def flush():
        nonlocal bullets
        if bullets:
            flow.append(ListFlowable([ListItem(Paragraph(fmt(b), LI), leftIndent=14, value='–') for b in bullets],
                                     bulletType='bullet', start='–', leftIndent=14, bulletFontName='DV', bulletFontSize=9.5))
            flow.append(Spacer(1, 4))
            bullets = []

    for line in path.read_text(encoding='utf-8').splitlines():
        line = line.rstrip()
        if not line:
            flush(); continue
        if line.startswith('@title '):
            sub = line[7:]
        elif line.startswith('## '):
            flush(); flow.append(Paragraph(fmt(line[3:]), H2))
        elif line.startswith('# '):
            title = line[2:]
        elif line.startswith('- '):
            bullets.append(line[2:])
        else:
            flush(); flow.append(Paragraph(fmt(line), P))
    flush()
    return title, sub, flow


def build(src, dst):
    title, sub, flow = parse(SRC / src)
    site = OP.get('SITE', '')

    def footer(c, d):
        c.saveState(); c.setFont('DV', 7.5); c.setFillColor(colors.HexColor('#777777'))
        c.drawString(20 * mm, 11 * mm, f'{site} · {title} · редакция от {OP.get("DATE", "")}')
        c.drawRightString(190 * mm, 11 * mm, f'стр. {d.page}')
        c.restoreState()

    doc = BaseDocTemplate(str(OUT / dst), pagesize=A4, leftMargin=20 * mm, rightMargin=20 * mm, topMargin=18 * mm,
                          bottomMargin=20 * mm, title=title, author=OP.get('NAME', ''))
    doc.addPageTemplates([PageTemplate(id='p', frames=[Frame(doc.leftMargin, doc.bottomMargin, doc.width, doc.height, id='f')], onPage=footer)])
    doc.build([Paragraph(escape(title), H1), Paragraph(fmt(sub), SUB)] + flow)
    print('OK', dst)


if __name__ == '__main__':
    OUT.mkdir(parents=True, exist_ok=True)
    for s, d in FILES.items():
        build(s, d)

# Незаполненная метка в готовом PDF недопустима: сборка падает с перечнем меток
# Заготовка в скобках ([ФИО …]) тоже считается незаполненной. Черновик с подсветкой: --draft
if MISSING and '--draft' not in sys.argv:
    raise SystemExit('PDF собраны, но в operator.json не заполнены метки: ' + ', '.join(sorted(MISSING))
                     + '. Заполните их и соберите заново — такие PDF публиковать нельзя.')
