"""SEO-Prüflauf über alle Seiten: Titel, Beschreibung, H1, Überschriften-Reihenfolge, Alt-Texte,
Canonical, JSON-LD, interne Links (404?), Anker-Ziele.
python3 -I seoaudit.py urls.txt
"""
import json
import os
import re
import sys
import urllib.request
from html.parser import HTMLParser

BASE = os.environ.get('BASE', 'http://localhost:8890')
urls = [u.strip() for u in open(sys.argv[1]) if u.strip() and 'sample-page' not in u]


class P(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.title = ''
        self.in_title = False
        self.title_done = False  # nur der erste <title> (im <head>), nicht <title> in SVG-Grafiken
        self.meta = {}
        self.heads = []
        self.cur_h = None
        self.imgs_noalt = []
        self.links = []
        self.ids = set()
        self.canon = None
        self.ld = []
        self.in_ld = False
        self.ld_buf = ''
        self.lang = None
        self.in_main = 0

    def handle_starttag(self, tag, a):
        a = dict(a)
        if a.get('id'):
            self.ids.add(a['id'])
        if tag == 'html':
            self.lang = a.get('lang')
        if tag == 'title' and not self.title_done:
            self.in_title = True
        if tag == 'meta' and (a.get('name') or a.get('property')):
            self.meta[a.get('name') or a.get('property')] = a.get('content', '')
        if tag == 'link' and a.get('rel') == 'canonical':
            self.canon = a.get('href')
        if re.fullmatch(r'h[1-6]', tag):
            self.cur_h = [int(tag[1]), '']
        if tag == 'img' and 'alt' not in a:
            self.imgs_noalt.append(a.get('src', '')[-60:])
        if tag == 'a' and a.get('href'):
            self.links.append(a['href'])
        if tag == 'script' and a.get('type') == 'application/ld+json':
            self.in_ld = True
            self.ld_buf = ''

    def handle_endtag(self, tag):
        if tag == 'title' and self.in_title:
            self.in_title = False
            self.title_done = True
        if self.cur_h and tag == 'h%d' % self.cur_h[0]:
            self.heads.append((self.cur_h[0], re.sub(r'\s+', ' ', self.cur_h[1]).strip()))
            self.cur_h = None
        if tag == 'script' and self.in_ld:
            self.in_ld = False
            self.ld.append(self.ld_buf)

    def handle_data(self, d):
        if self.in_title:
            self.title += d
        if self.cur_h is not None:
            self.cur_h[1] += d
        if self.in_ld:
            self.ld_buf += d


def get(u):
    try:
        with urllib.request.urlopen(urllib.request.Request(u, headers={'User-Agent': 'audit'}), timeout=60) as r:
            return r.status, r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, ''


internal = {}
problems = []
for u in urls:
    st, html = get(BASE + u)
    p = P()
    p.feed(html)
    out = []
    t = p.title.strip()
    d = p.meta.get('description', '')
    if not (25 <= len(t) <= 65):
        out.append('Titel %d Zeichen: %s' % (len(t), t))
    if not d:
        out.append('keine Meta-Beschreibung')
    elif not (70 <= len(d) <= 165):
        out.append('Beschreibung %d Zeichen' % len(d))
    h1 = [h for h in p.heads if h[0] == 1]
    if len(h1) != 1:
        out.append('H1 x%d %s' % (len(h1), [h[1][:40] for h in h1]))
    prev = 0
    for lvl, txt in p.heads:
        if prev and lvl > prev + 1:
            out.append('Sprung h%d→h%d bei „%s“' % (prev, lvl, txt[:40]))
        prev = lvl
    empty = [lvl for lvl, txt in p.heads if not txt]
    if empty:
        out.append('leere Überschriften %s' % empty)
    if p.imgs_noalt:
        out.append('img ohne alt: %s' % p.imgs_noalt[:3])
    if not p.canon:
        out.append('kein canonical')
    if p.lang not in ('de-AT', 'de-DE', 'de'):
        out.append('lang=%s' % p.lang)
    for blob in p.ld:
        try:
            json.loads(blob)
        except Exception as e:  # noqa: BLE001
            out.append('JSON-LD kaputt: %s' % str(e)[:60])
    for h in p.links:
        if h.startswith('#') and len(h) > 1 and h[1:] not in p.ids and h != '#consent-change':
            out.append('Anker ohne Ziel: %s' % h)
        m = re.match(r'(?:' + re.escape(BASE) + r')?(/[^#?]*)', h)
        if m and not h.startswith('//') and (h.startswith('/') or h.startswith(BASE)):
            path = m.group(1)
            if re.search(r'\.(css|js|png|jpe?g|webp|svg|pdf|xml|ico|woff2?)$', path) or path.startswith('/wp-'):
                continue
            internal.setdefault(path, set()).add(u)
    print('%-45s %s' % (u, ' | '.join(out) if out else 'ok'))
    print('   H:', ' '.join('h%d' % lvl for lvl, _ in p.heads))

print('\nInterne Ziele:', len(internal))
for path, src in sorted(internal.items()):
    st, _ = get(BASE + path)
    if st != 200:
        print('LINK %s -> %s (von %s)' % (path, st, sorted(src)[:4]))
