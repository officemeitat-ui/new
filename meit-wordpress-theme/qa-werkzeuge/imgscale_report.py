"""Auswertung imgscale-*.json: gruppiert nach Bild/Stelle, zeigt Seiten mit dem schlechtesten Wert."""
import json, sys, collections

files = sys.argv[1:]
data = {}
for f in files:
    data.update(json.load(open(f)))

DPR = {'m': 3, 'd': 2}
groups = collections.defaultdict(list)
svg = collections.defaultdict(list)
stats = collections.Counter()
for key, items in data.items():
    mode, url = key.split(' ', 1)
    for it in items:
        stats[mode + ' ' + it['k']] += 1
        if it['k'] == 'svg':
            svg[(mode, it['s'])].append((it['minPx'], url, it['box'], it['minT']))
            continue
        e = it['q'] * DPR[mode]  # Bildpixel je CSS-Pixel
        it['e'] = round(e, 2)
        g = (mode, it['s'].split(' < ')[0] + ' < ' + it['s'].split(' < ')[1] if ' < ' in it['s'] else it['s'])
        groups[g].append((url, it))

print('Anzahl:', dict(stats))
print()

def show(title, cond, sortkey, fmt):
    rows = []
    for (mode, s), lst in groups.items():
        hits = [(u, it) for u, it in lst if cond(mode, it)]
        if hits:
            hits.sort(key=lambda x: sortkey(x[1]))
            rows.append((mode, s, hits))
    print('=' * 8, title, '=' * 8, f'({sum(len(r[2]) for r in rows)} Treffer)')
    for mode, s, hits in sorted(rows, key=lambda r: sortkey(r[2][0][1])):
        u, it = hits[0]
        print(f'[{mode}] {s}  ×{len(hits)}')
        for u, it in hits[:4]:
            print('     ', fmt(it), u)
    print()

show('UNSCHARF (Bild wird hochgezogen, e<1.0)', lambda m, it: it['e'] < 1.0, lambda it: it['e'],
     lambda it: f"e={it['e']} nat={it['nat']} box={it['box']} fit={it['fit']} {it['src']}")
show('WEICH auf Retina (1.0<=e<1.5)', lambda m, it: 1.0 <= it['e'] < 1.5, lambda it: it['e'],
     lambda it: f"e={it['e']} nat={it['nat']} box={it['box']} fit={it['fit']} {it['src']}")
show('VERSCHWENDUNG (e>4 bzw. >3 am Desktop)', lambda m, it: it['e'] > (4.2 if m == 'm' else 3.2) and it['nat'][0] * it['nat'][1] > 300000, lambda it: -it['e'],
     lambda it: f"e={it['e']} nat={it['nat']} box={it['box']} sizes='{it.get('sizes','')}' {it['src']}")
show('VERZERRT (>2 %)', lambda m, it: it.get('distort', 0) > 0.02, lambda it: -it.get('distort', 0),
     lambda it: f"distort={it.get('distort')} nat={it['nat']} box={it['box']} {it['src']}")
show('STARK BESCHNITTEN (>40 % weg)', lambda m, it: it.get('crop', 0) > 0.40, lambda it: -it.get('crop', 0),
     lambda it: f"crop={it['crop']} nat={it['nat']} box={it['box']} pos={it.get('pos','')} {it['src']}")

print('=' * 8, 'SCHAUBILDER (SVG mit Beschriftung): kleinste Schrift', '=' * 8)
for (mode, s), lst in sorted(svg.items(), key=lambda kv: min(x[0] for x in kv[1])):
    lst.sort()
    mn = lst[0]
    flag = '  <-- klein' if mn[0] < (11 if mode == 'm' else 12) else ''
    print(f'[{mode}] {s}  ×{len(lst)}  min {mn[0]}px "{mn[3]}" box={mn[2]} {mn[1]}{flag}')
