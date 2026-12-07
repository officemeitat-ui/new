"""Statische HTML-Vorschau der lokalen WordPress-Seite erzeugen.

python3 export_static.py <urls.txt> <ausgabe-ordner>

- Jede Seite wird zu <pfad>/index.html, Links zwischen Seiten werden relativ.
- Stylesheets, Skripte, Schriften und Bilder (inkl. srcset und url() in CSS) werden mitkopiert.
- Server-Funktionen (REST: Suche, Chat, Formulare, Web-/Mail-Check) bleiben unverändert und
  funktionieren in der Vorschau nicht.
"""
import base64
import os
import posixpath
import re
import sys
import urllib.parse
import urllib.request

BASE = os.environ.get('BASE', 'http://localhost:8890')
opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))

urls_file, out = sys.argv[1], sys.argv[2]
SKIP = {'/baukasten-test/', '/sample-page/'}
pages = []
for line in open(urls_file, encoding='utf-8'):
    u = line.strip()
    if not u:
        continue
    p = urllib.parse.urlparse(u).path or '/'
    if not p.endswith('/'):
        p += '/'
    if p not in SKIP:
        pages.append(p)
page_set = set(pages)

assets_done = {}
missing = []


def get(url):
    try:
        with opener.open(url, timeout=60) as r:
            return r.status, r.read()
    except urllib.error.HTTPError as e:
        return e.code, e.read()
    except Exception as e:  # noqa: BLE001
        return 0, str(e).encode()


def page_file(path):
    return 'index.html' if path == '/' else path.strip('/') + '/index.html'


def rel(from_file, to_file):
    return posixpath.relpath(to_file, posixpath.dirname(from_file) or '.')


def fetch_asset(path):
    """Datei unter wp-content/wp-includes herunterladen (ohne Query), CSS rekursiv auflösen."""
    path = urllib.parse.unquote(path)
    if path in assets_done:
        return assets_done[path]
    local = path.lstrip('/')
    assets_done[path] = local
    status, data = get(BASE + urllib.parse.quote(path))
    if status != 200:
        missing.append((status, path))
        return local
    dest = os.path.join(out, local)
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    if path.endswith('.css'):
        css = data.decode('utf-8', 'replace')
        css = rewrite_css(css, path)
        data = css.encode('utf-8')
    with open(dest, 'wb') as f:
        f.write(data)
    return local


def data_uri(path):
    """Schrift/Icon als data:-URI (funktioniert auch beim Öffnen per Doppelklick, file://)."""
    status, data = get(BASE + urllib.parse.quote(urllib.parse.unquote(path)))
    if status != 200:
        missing.append((status, path))
        return None
    mime = 'font/woff2' if path.endswith('.woff2') else 'image/svg+xml'
    return 'data:' + mime + ';base64,' + base64.b64encode(data).decode('ascii')


def rewrite_css(css, css_path):
    def repl(m):
        raw = m.group(2).strip()
        if raw.startswith(('data:', '#', '%23')) or not raw:
            return m.group(0)
        if raw.startswith(BASE):
            target = urllib.parse.urlparse(raw).path
        elif raw.startswith(('http://', 'https://', '//')):
            return m.group(0)
        else:
            target = posixpath.normpath(posixpath.join(posixpath.dirname(css_path), urllib.parse.urlparse(raw).path))
        if target.endswith(('.woff2', '.svg')):
            uri = data_uri(target)
            if uri:
                return 'url("' + uri + '")'
        local = fetch_asset(target)
        return 'url(' + m.group(1) + rel(css_path.lstrip('/'), local) + m.group(1) + ')'
    return re.sub(r'url\(\s*([\'"]?)([^\'")]+)\1\s*\)', repl, css)


URL_RE = re.compile(re.escape(BASE) + r'(/[^"\'\s<>)\\,]*)?')


FONT_STYLE_RE = re.compile(r"<style class='wp-fonts-local'>(.*?)</style>", re.S)
PRELOAD_FONT_RE = re.compile(r'<link rel="preload"[^>]*as="font"[^>]*>\n?')
FONT_CSS = 'wp-content/vorschau-schriften.css'


def fonts_css(html):
    m = FONT_STYLE_RE.search(html)
    if not m or os.path.exists(os.path.join(out, FONT_CSS)):
        return
    css = m.group(1).replace(BASE, '')
    css = rewrite_css(css, '/' + FONT_CSS)
    os.makedirs(os.path.join(out, 'wp-content'), exist_ok=True)
    open(os.path.join(out, FONT_CSS), 'w', encoding='utf-8').write(css)


NOINDEX = '<meta name="robots" content="noindex, nofollow">'
CANON_RE = re.compile(r'<link[^>]+rel=["\']canonical["\'][^>]*>\s*', re.I)
ROBOTS_RE = re.compile(r'<meta[^>]+name=["\']robots["\'][^>]*>\s*', re.I)


def rewrite_html(html, from_file):
    # Vorschau nie in Google: noindex, kein Canonical auf die Testadresse.
    html = CANON_RE.sub('', html)
    html = ROBOTS_RE.sub('', html)
    html = html.replace('<head>', '<head>' + NOINDEX, 1) if '<head>' in html else re.sub(r'(<head[^>]*>)', r'\1' + NOINDEX, html, count=1)
    fonts_css(html)
    html = FONT_STYLE_RE.sub(lambda m: '<link rel="stylesheet" href="' + rel(from_file, FONT_CSS) + '">', html)
    html = PRELOAD_FONT_RE.sub('', html)
    def repl(m):
        full = m.group(1) or '/'
        parsed = urllib.parse.urlparse(full)
        path = parsed.path or '/'
        frag = ('#' + parsed.fragment) if parsed.fragment else ''
        if path.startswith(('/wp-content/', '/wp-includes/')) and not path.endswith('/'):
            return rel(from_file, fetch_asset(path)) + frag
        if path.startswith('/wp-content/') and path.endswith('/'):
            return rel(from_file, path.strip('/')) + '/'
        p = path if path.endswith('/') else path + '/'
        if p in page_set:
            q = ('?' + parsed.query) if parsed.query else ''
            return rel(from_file, page_file(p)) + q + frag
        return m.group(0)  # REST, Feeds, Admin: unverändert
    return URL_RE.sub(repl, html)


os.makedirs(out, exist_ok=True)
for path in pages:
    status, data = get(BASE + path)
    if status != 200:
        missing.append((status, path))
        continue
    f = page_file(path)
    html = rewrite_html(data.decode('utf-8', 'replace'), f)
    dest = os.path.join(out, f)
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    open(dest, 'w', encoding='utf-8').write(html)
    print('Seite', path)

# Icon-Ordner komplett (wird von Skripten per Name angesprochen)
theme_icons = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'meit', 'assets', 'icons')
for name in sorted(os.listdir(theme_icons)):
    if name.endswith('.svg'):
        fetch_asset('/wp-content/themes/meit/assets/icons/' + name)

# 404-Seite des Themes
status, data = get(BASE + '/diese-seite-gibt-es-nicht/')
open(os.path.join(out, '404.html'), 'w', encoding='utf-8').write(rewrite_html(data.decode('utf-8', 'replace'), '404.html'))

print('Seiten:', len(pages), 'Dateien:', len(assets_done))
for s, p in missing:
    print('FEHLT', s, p)
