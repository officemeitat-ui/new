"""Dunkle Ansicht erzeugen: meit/assets/css/dark/<datei>.css aus den Stylesheets des Themes ableiten.

python3 dark_css.py            (im Ordner qa-werkzeuge; braucht: pip install tinycss2)

Grundidee: Für jede Regel, die eine helle Fläche oder dunkle Schrift setzt, entsteht dieselbe Regel
mit dem Präfix :where(html[data-scheme="dark"]) (zählt nicht zur Gewichtung) und umgerechneten Farben.
Jede Datei bekommt ihre Ergänzung dark/<datei>.css, die die Website direkt hinter dem Original lädt
(inc/setup.php, Filter style_loader_tag) – so bleibt die Rangfolge der Regeln wie im Original:
  - helle Flächen (weiß, Nebel, zarte Tönungen)  -> dunkle Flächen im Dunkelton der früheren meit.at (#17252a)
  - dunkle/graue Schrift                          -> helle Schrift, farbige Schrift heller
  - dunkle Linien (rgba(10,18,32,…))               -> helle, durchscheinende Linien
Türkis, Signalfarben auf Flächen, Schatten, Bilder und bereits dunkle Bereiche bleiben, wie sie sind.
Hand-Regeln (Seitengrund, WordPress-Farbklassen, Logo, Sonderfälle) stehen in dark-hand.css und
werden zu dark/basis.css (geladen nach main.css). Nach Änderungen an den Stylesheets neu erzeugen.
"""
import colorsys
import os
import re
import sys

import tinycss2

HERE = os.path.dirname(os.path.abspath(__file__))
CSS_DIR = os.path.join(HERE, '..', 'meit', 'assets', 'css')
OUT_DIR = os.path.join(CSS_DIR, 'dark')
HAND = os.path.join(HERE, 'dark-hand.css')
# Reihenfolge wie auf der Website geladen. light.css gilt nur im hellen Stil, admin/editor/print nie.
FILES = ['content.css', 'main.css', 'motion.css', 'tools.css', 'warnungen.css', 'werkzeuge.css', 'szene.css', 'story.css',
         'cyber.css', 'lexikon.css', 'profil.css', 'anfrage.css', 'chat.css', 'logo3d.css',
         'erlebnis.css']
P = ':where(html[data-scheme="dark"])'
P_ROOT = 'html[data-scheme="dark"]'
HTML_CLASSES = {'js', 'fx', 'fx-off', 'intro', 'vt-back', 'vt-scheme', 'no-js'}
# Diese Variablen tragen Markenfarben (Customizer) – nie umfärben.
PROTECTED = {'--cyan', '--cyan-2', '--brand-accent', '--tq-rgb', '--wp--preset--color--cyan'}
# Signalfarben-Variablen der Bausteine (Schrift, Punkte, Balken) – immer wie Schrift aufhellen, auch Nachtblau.
TONE_VARS = {'--c', '--tone'}
# Regeln, deren Bereich ohnehin dunkel gestaltet ist, nicht anfassen.
# Wellen-Übergänge (meit-shape) stehen als Hand-Regeln in dark-hand.css; kleine Logo-Kacheln bleiben weiß.
SKIP_SEL = re.compile(r'is-style-section-dark|meit-search|site-nav\.is-open|story-|meit-story|sz--night|meit-chat__head|meit-shape|net-nodes|meit-area__dot|status-panel__mark|radar__mark|meit-cursor|meit-brandbox|meit-logovideo|meit-tagline')

TEXT = {'color', 'fill', 'stroke', 'caret-color', 'text-decoration-color', '-webkit-text-fill-color',
        '-webkit-text-stroke-color', 'outline-color', 'text-emphasis-color', 'column-rule-color', 'accent-color'}
BG = {'background', 'background-color', 'background-image'}
BORDER_RE = re.compile(r'^(border(-(top|right|bottom|left|block|inline)(-(start|end))?)?(-color)?|outline|column-rule)$')
SHADOW = {'box-shadow', 'text-shadow', 'filter', 'drop-shadow'}


def kind_of(prop):
    prop = prop.lower()
    if prop in TEXT:
        return 'text'
    if prop in BG:
        return 'bg'
    if BORDER_RE.match(prop):
        return 'border'
    return None


# ---------- Farben ----------

NAMED = {'white': (255, 255, 255, 1.0), 'black': (0, 0, 0, 1.0)}
COLOR_RE = re.compile(r'#[0-9a-fA-F]{8}\b|#[0-9a-fA-F]{6}\b|#[0-9a-fA-F]{4}\b|#[0-9a-fA-F]{3}\b|rgba?\([^()]*\)|hsla?\([^()]*\)|\b(?:white|black)\b')


def parse_color(s):
    s = s.strip()
    if s.lower() in NAMED:
        return NAMED[s.lower()]
    if s.startswith('#'):
        h = s[1:]
        if len(h) in (3, 4):
            h = ''.join(c * 2 for c in h)
        r, g, b = int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16)
        a = int(h[6:8], 16) / 255 if len(h) == 8 else 1.0
        return (r, g, b, a)
    m = re.match(r'(rgba?|hsla?)\(([^()]*)\)', s, re.I)
    if not m:
        return None
    parts = [p for p in re.split(r'[\s,/]+', m.group(2).strip()) if p]
    if len(parts) < 3:
        return None
    try:
        def num(p, scale):
            return float(p[:-1]) / 100 * scale if p.endswith('%') else float(p)
        if m.group(1).lower().startswith('rgb'):
            r, g, b = (num(p, 255) for p in parts[:3])
        else:
            hh = float(parts[0].replace('deg', '')) / 360
            ss, ll = num(parts[1], 1), num(parts[2], 1)
            if ss > 1:
                ss /= 100
            if ll > 1:
                ll /= 100
            r, g, b = (x * 255 for x in colorsys.hls_to_rgb(hh, ll, ss))
        a = num(parts[3], 1) if len(parts) > 3 else 1.0
        return (r, g, b, a)
    except ValueError:
        return None


def fmt(c):
    r, g, b, a = c
    r, g, b = (max(0, min(255, round(x))) for x in (r, g, b))
    if a >= 0.999:
        return '#%02x%02x%02x' % (r, g, b)
    return 'rgba(%d, %d, %d, %s)' % (r, g, b, ('%.3f' % a).rstrip('0').rstrip('.'))


def hls(c):
    return colorsys.rgb_to_hls(c[0] / 255, c[1] / 255, c[2] / 255)


def from_hls(h, l, s, a):
    r, g, b = colorsys.hls_to_rgb(h, max(0, min(1, l)), max(0, min(1, s)))
    return (r * 255, g * 255, b * 255, a)


def luminance(c):
    def f(x):
        x /= 255
        return x / 12.92 if x <= 0.03928 else ((x + 0.055) / 1.055) ** 2.4
    return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2])


# Grundton #17252a (seit 2.58.1): der Dunkelton der früheren meit.at statt Nachtblau.
NAVY_H = 196 / 360


def map_text(c):
    if c[3] <= 0.02 or luminance(c) >= 0.3:
        return c
    h, l, s = hls(c)
    # Grau und sehr dunkle Töne (Nachtblau, Marine) werden neutral hell, nicht bläulich.
    if s < 0.35 or l < 0.22:
        return from_hls(h if s > 0.05 else NAVY_H, min(0.93, max(0.62, 0.95 - l * 0.75)), min(s, 0.18), c[3])
    return from_hls(h, max(l, 0.66), min(s, 0.85), c[3])


def map_bg(c):
    if c[3] <= 0.02:
        return c
    h, l, s = hls(c)
    if l >= 0.8:
        if c[3] < 0.3:
            return c
        # auch bläuliche Nebeltöne (--mist): sonst stünde ein blauer Abschnitt neben dem Grundton
        if s <= 0.12 or (l >= 0.9 and 0.53 < h < 0.65):
            h, s2 = NAVY_H, 0.32
        else:
            s2 = min(s, 0.55) * 0.75
        return from_hls(h, min(0.28, max(0.11, 0.155 + (1 - l) * 0.9)), s2, c[3])
    if l <= 0.3 and c[3] <= 0.2 and s < 0.6:
        return (255, 255, 255, min(0.5, c[3] * 1.1))
    if 0.55 <= l < 0.8 and s < 0.5 and c[3] > 0.3:
        return from_hls(h, min(0.42, max(0.2, 1.0 - l)), min(s, 0.4), c[3])
    return c


def map_border(c):
    if c[3] <= 0.02:
        return c
    h, l, s = hls(c)
    if l <= 0.3 and c[3] < 0.5 and s < 0.6:
        return (255, 255, 255, min(0.22, max(0.06, c[3] * 1.2)))
    if l >= 0.75 and c[3] >= 0.5:
        if s <= 0.12:
            h, s = NAVY_H, 0.25
        return from_hls(h, min(0.34, max(0.18, 0.2 + (1 - l) * 0.9)), min(s, 0.45), c[3])
    if l <= 0.3 and c[3] >= 0.5 and s < 0.6:
        return map_text(c)
    return c


MAPPERS = {'text': map_text, 'bg': map_bg, 'border': map_border}


# ---------- Werte umschreiben ----------

def find_vars(value):
    """Alle var(...) mit Klammer-Ausgleich: Liste (start, end, name, fallback)."""
    out = []
    i = 0
    while True:
        i = value.find('var(', i)
        if i < 0:
            return out
        depth, j = 0, i + 3
        while j < len(value):
            if value[j] == '(':
                depth += 1
            elif value[j] == ')':
                depth -= 1
                if depth == 0:
                    break
            j += 1
        inner = value[i + 4:j]
        m = re.match(r'\s*(--[\w-]+)\s*(?:,(.*))?$', inner, re.S)
        if m:
            out.append((i, j + 1, m.group(1), (m.group(2) or '').strip()))
        i = j + 1


def protect_urls(value):
    urls = []

    def keep(m):
        urls.append(m.group(0))
        return '\x00%d\x00' % (len(urls) - 1)
    return re.sub(r'url\([^)]*\)', keep, value), urls


def restore_urls(value, urls):
    return re.sub('\x00(\\d+)\x00', lambda m: urls[int(m.group(1))], value)


class Vars:
    def __init__(self):
        self.defs = {}    # name -> [value]
        self.kinds = {}   # name -> {kind}
        self.deps = {}    # name -> {referenced names}

    def resolve(self, name, fallback='', depth=0):
        """Eindeutige Farbe einer Variable (über Verweise), sonst None."""
        if depth > 6:
            return None
        vals = set(self.defs.get(name, []))
        if not vals:
            vals = {fallback} if fallback else set()
        found = set()
        for v in vals:
            c = self.value_color(v, depth)
            if c is None:
                return None
            found.add(fmt(c))
        if len(found) != 1:
            return None
        return parse_color(found.pop())

    def value_color(self, v, depth=0):
        v = v.strip()
        vs = find_vars(v)
        if len(vs) == 1 and vs[0][0] == 0 and vs[0][1] == len(v):
            return self.resolve(vs[0][2], vs[0][3], depth + 1)
        if COLOR_RE.fullmatch(v):
            return parse_color(v)
        return None

    def redefinable(self, name):
        k = self.kinds.get(name, set())
        # Nur Variablen, die in den Stylesheets auch definiert werden, lassen sich umdefinieren.
        return name not in PROTECTED and len(k) == 1 and name in self.defs


V = Vars()
log = []


def keep_shine(mapper):
    """Halbdurchsichtiges Weiß in Verläufen mit transparenten Stellen ist ein Glanz/Lichtreflex – bleibt."""
    def m(c):
        if c[3] < 0.999 and hls(c)[1] >= 0.8:
            return c
        return mapper(c)
    return m


def map_value(value, kind, allow=True):
    """Farben in einem Wert umrechnen. Gibt neuen Wert oder None (keine Änderung)."""
    if not allow:
        return None
    mapper = MAPPERS[kind]
    if kind == 'bg' and 'gradient' in value and re.search(r'transparent|rgba\([^)]*,\s*0\)', value):
        mapper = keep_shine(mapper)
    v, urls = protect_urls(value)
    changed = False
    # 1) var(--x) ohne eigene Umdefinition: auflösen und als feste Farbe einsetzen
    parts, last = [], 0
    for start, end, name, fb in find_vars(v):
        if start < last:
            continue
        if name in PROTECTED or V.redefinable(name):
            continue
        c = V.resolve(name, fb)
        if c is None:
            continue
        n = mapper(c)
        if fmt(n) != fmt(c):
            parts.append(v[last:start])
            parts.append(fmt(n))
            last = end
            changed = True
    if changed:
        parts.append(v[last:])
        v = ''.join(parts)

    # 2) feste Farben (nicht innerhalb von var()-Rückfallwerten, die bleiben unberührt)
    var_spans = [(s, e) for s, e, _, _ in find_vars(v)]

    def repl(m):
        nonlocal changed
        if any(s <= m.start() < e for s, e in var_spans):
            return m.group(0)
        c = parse_color(m.group(0))
        if c is None:
            return m.group(0)
        n = mapper(c)
        if fmt(n) == fmt(c):
            return m.group(0)
        changed = True
        return fmt(n)
    v = COLOR_RE.sub(repl, v)
    return restore_urls(v, urls) if changed else None


def tone_like(value):
    """Keine fast schwarze, deckende Farbe (das wäre eine Fläche wie --ink), sondern ein Farbton."""
    c = V.value_color(value)
    if c is None:
        return False
    h, l, s = hls(c)
    return not (l < 0.16 and c[3] >= 0.9)


def custom_kind_guess(name):
    n = name.lower()
    if re.search(r'line|border|rule', n):
        return 'border'
    if re.search(r'bg|surface|paper|mist|tile|tint|soft|section|card|panel|fill', n):
        return 'bg'
    if re.search(r'ink|text|fg|label|muted|slate|title|copy', n):
        return 'text'
    return None


# ---------- Selektoren ----------

def prefix_selector(sel):
    sel = sel.strip()
    if not sel or '::view-transition' in sel or sel.startswith('@'):
        return None
    if sel.startswith(':root'):
        return P_ROOT + sel[5:]
    m = re.match(r'^html(?![\w-])', sel)
    if m:
        return 'html:where([data-scheme="dark"])' + sel[4:]
    m = re.match(r'^((?:\.[\w-]+)+)(?=[\s>+~]|$|:)', sel)
    if m:
        classes = m.group(1).strip('.').split('.')
        if all(c in HTML_CLASSES for c in classes):
            return P + sel
    return P + ' ' + sel


def split_selectors(prelude):
    out, depth, cur = [], 0, ''
    for ch in prelude:
        if ch in '([':
            depth += 1
        elif ch in ')]':
            depth -= 1
        if ch == ',' and depth == 0:
            out.append(cur)
            cur = ''
        else:
            cur += ch
    out.append(cur)
    return [s.strip() for s in out if s.strip()]


# ---------- Durchlauf ----------

def decls_of(rule):
    res = []
    for d in tinycss2.parse_declaration_list(rule.content, skip_comments=True, skip_whitespace=True):
        if d.type != 'declaration':
            continue
        res.append((d.name, tinycss2.serialize(d.value).strip(), d.important))
    return res


def walk(rules, fn, ctx=()):
    for r in rules:
        if r.type == 'qualified-rule':
            fn(r, ctx)
        elif r.type == 'at-rule' and r.lower_at_keyword in ('media', 'supports', 'container', 'layer') and r.content is not None:
            inner = tinycss2.parse_rule_list(r.content, skip_comments=True, skip_whitespace=True)
            walk(inner, fn, ctx + ('@%s %s' % (r.at_keyword, tinycss2.serialize(r.prelude).strip()),))
        elif r.type == 'at-rule' and r.lower_at_keyword == 'keyframes' and r.content is not None:
            if COLOR_RE.search(tinycss2.serialize(r.content)):
                log.append('Keyframes mit Farben (nicht umgerechnet): ' + tinycss2.serialize(r.prelude).strip())


def collect(r, ctx):
    for name, value, _ in decls_of(r):
        if name.startswith('--'):
            V.defs.setdefault(name, []).append(value)
            for _, _, ref, _ in find_vars(value):
                V.deps.setdefault(name, set()).add(ref)
            continue
        k = kind_of(name)
        if not k:
            continue
        for _, _, ref, _ in find_vars(value):
            V.kinds.setdefault(ref, set()).add(k)


BRAND = {'--cyan', '--cyan-2', '--brand-accent', '--wp--preset--color--cyan'}


def bg_is_fixed_mid(decls):
    """Setzt die Regel eine kräftige (nicht helle, nicht dunkle) Fläche, z. B. Türkis-Knopf?
    Zählt auch Flächen-Variablen derselben Regel (--btn-bg: var(--cyan))."""
    bg_refs = {ref for n, v, _ in decls if kind_of(n) == 'bg' for _, _, ref, _ in find_vars(v)}
    for name, value, _ in decls:
        if name.startswith('--'):
            # Nur Flächen-Variablen dieser Regel selbst (--btn-bg …), keine Farbpaletten eines Containers.
            if V.kinds.get(name) != {'bg'} or not (name.endswith('-bg') or name in bg_refs):
                continue
        elif kind_of(name) != 'bg':
            continue
        v, _ = protect_urls(value)
        cols = []
        for _, _, ref, fb in find_vars(v):
            if ref in BRAND:
                cols.append((0, 188, 212, 1.0))
                continue
            c = V.resolve(ref, fb)
            if c:
                cols.append(c)
        # rgba(var(--tq-rgb), …) ist eine Tönung, keine kräftige Fläche – nicht mitzählen.
        v = re.sub(r'rgba?\(\s*var\([^)]*\)[^)]*\)', '', v)
        for m in COLOR_RE.finditer(v):
            c = parse_color(m.group(0))
            if c:
                cols.append(c)
        for c in cols:
            h, l, s = hls(c)
            if c[3] >= 0.85 and 0.25 < l < 0.8 and s >= 0.35:
                return True
    return False


blocks = []  # (ctx, selector, [(name, value, important)])


def convert(r, ctx):
    prelude = tinycss2.serialize(r.prelude).strip()
    if SKIP_SEL.search(prelude):
        return
    decls = decls_of(r)
    fixed_bg = bg_is_fixed_mid(decls)
    # Verlauf als Schriftfarbe (background-clip: text) – wie Schrift behandeln, nicht wie Fläche.
    clip_text = any(n in ('background-clip', '-webkit-background-clip') and v.strip() == 'text' for n, v, _ in decls)
    out = []
    for name, value, imp in decls:
        if name.startswith('--'):
            if name in PROTECTED:
                continue
            ks = V.kinds.get(name, set())
            k = next(iter(ks)) if len(ks) == 1 else None
            if k is None and 'text' in ks and not re.match(r'^(:root|html|body)\b', prelude) and (name in TONE_VARS or tone_like(value)):
                # Signalfarben-Variable eines Bausteins (Schrift UND Punkt/Balken): wie Schrift aufhellen.
                k = 'text'
            if k is None and not ks:
                k = custom_kind_guess(name)
                if k and V.value_color(value) is not None:
                    log.append('Variable ohne Verwendung, geraten als %s: %s' % (k, name))
            if k is None:
                continue
            if k == 'text' and fixed_bg:
                continue
            n = map_value(value, k)
            if n is not None:
                out.append((name, n, imp))
            continue
        k = kind_of(name)
        if not k:
            continue
        if k == 'bg' and clip_text:
            k = 'text'
        if k == 'text' and fixed_bg:
            continue  # Schrift auf Türkis & Co. bleibt
        n = map_value(value, k)
        if n is not None:
            out.append((name, n, imp))
    if not out:
        return
    sels = [prefix_selector(s) for s in split_selectors(prelude)]
    sels = [s for s in sels if s]
    if sels:
        blocks.append((ctx, ',\n'.join(sels), out))


def main():
    sheets = []
    for f in FILES:
        path = os.path.join(CSS_DIR, f)
        if not os.path.exists(path):
            continue
        rules = tinycss2.parse_stylesheet(open(path, encoding='utf-8').read(), skip_comments=True, skip_whitespace=True)
        sheets.append((f, rules))
        walk(rules, collect)
    # Verwendungsart über Variablen-Ketten weitergeben (--t-text: var(--slate) …)
    for _ in range(8):
        for name, refs in V.deps.items():
            for ref in refs:
                V.kinds.setdefault(ref, set()).update(V.kinds.get(name, set()))
    os.makedirs(OUT_DIR, exist_ok=True)
    total = 0
    head = ('/*! ME-IT – Dunkle Ansicht für %s. AUTOMATISCH ERZEUGT mit qa-werkzeuge/dark_css.py –\n'
            ' * nicht von Hand ändern, sondern neu erzeugen. Wird direkt hinter %s geladen.\n'
            ' * Nur am Bildschirm: Ausdrucke bleiben schwarz auf weiß. */\n')
    for f, rules in sheets:
        start = len(blocks)
        walk(rules, convert)
        css = [head % (f, f), '@media screen {\n']
        for ctx, sel, decls in blocks[start:]:
            body = ''.join('\t%s: %s%s;\n' % (n, v, ' !important' if imp else '') for n, v, imp in decls)
            rule = '%s {\n%s}\n' % (sel, body)
            for at in reversed(ctx):
                rule = '%s {\n%s}\n' % (at, rule)
            css.append(rule)
        text = ''.join(css) + '}\n'
        target = os.path.join(OUT_DIR, f)
        if len(blocks) == start:
            if os.path.exists(target):
                os.remove(target)
            continue
        # „html.js“ in der Vorlage meint dasselbe Element wie das Präfix: beides zusammenziehen
        text = text.replace(P + ' :where(html.js) ', ':where(html.js[data-scheme="dark"]) ')
        open(target, 'w', encoding='utf-8').write(text)
        total += len(text)
        print('%-15s %4d Regeln %7d Bytes' % (f, len(blocks) - start, len(text)))
    hand = open(HAND, encoding='utf-8').read() if os.path.exists(HAND) else ''
    open(os.path.join(OUT_DIR, 'basis.css'), 'w', encoding='utf-8').write(
        '/*! ME-IT – Dunkle Ansicht: Grundregeln (aus qa-werkzeuge/dark-hand.css). Wird nach main.css geladen. */\n' + hand)
    print('Gesamt', total + len(hand), 'Bytes ->', os.path.relpath(OUT_DIR, HERE))
    for line in sorted(set(log)):
        print('  Hinweis:', line)


if __name__ == '__main__':
    sys.exit(main())
