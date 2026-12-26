#!/usr/bin/env python3
"""Скачивает шрифты сайта (основной — Onest) и ретро-тем (Oswald, Roboto Slab, Poiret One, Jost, Playfair Display, PT Serif, Onest, Manrope, Golos Text, Wix Madefor Text, JetBrains Mono, Literata, Carlito, Ubuntu; кириллица+латиница)
в public/fonts/retro и создаёт public/css/retro-fonts.css. Запускать с доступом в интернет:
    python3 tools/fetch_retro_fonts.py
"""
import re, os, urllib.request
root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
out = os.path.join(root, 'public', 'fonts', 'retro'); os.makedirs(out, exist_ok=True)
url = ('https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600'
       '&family=Roboto+Slab:wght@400;700;800&family=Poiret+One&family=Jost:wght@400;500;600&family=Playfair+Display:wght@700;900&family=PT+Serif:wght@400;700&family=Onest:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Golos+Text:wght@400;500;600;700&family=Wix+Madefor+Text:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Literata:wght@400;500;600;700&family=Carlito:wght@400;700&family=Ubuntu:wght@400;500;700&display=swap')
req = lambda u: urllib.request.urlopen(urllib.request.Request(u, headers={'User-Agent': 'Mozilla/5.0 Chrome/120'})).read()
css = req(url).decode()
res = []
for block in re.findall(r'/\*\s*([\w-]+)\s*\*/\s*(@font-face\s*\{.*?\})', css, re.S):
    subset, face = block
    if subset not in ('cyrillic', 'latin'):
        continue
    m = re.search(r'url\((https:[^)]+\.woff2)\)', face)
    name = re.sub(r'\W+', '-', re.search(r"font-family:\s*'([^']+)'", face).group(1)).lower()
    w = re.search(r'font-weight:\s*(\d+)', face).group(1)
    fn = f'{name}-{w}-{subset}.woff2'
    open(os.path.join(out, fn), 'wb').write(req(m.group(1)))
    res.append(face.replace(m.group(1), f'/fonts/retro/{fn}'))
open(os.path.join(root, 'public', 'css', 'retro-fonts.css'), 'w').write('\n'.join(res) + '\n')
print('Готово:', len(res), 'начертаний')
