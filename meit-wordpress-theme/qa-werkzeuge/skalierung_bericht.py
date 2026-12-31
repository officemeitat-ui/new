"""Auswertung zu skalierung.js: fasst die Funde eines Prüflaufs zusammen und vergleicht zwei Läufe.

python3 skalierung_bericht.py lauf1/                 Bericht (Markdown) auf die Konsole
python3 skalierung_bericht.py lauf1/ lauf2/          zusätzlich: was nur in einem der beiden Läufe auftaucht

Gleiche Funde werden zusammengelegt (Zahlen im Text zählen dabei nicht), mit den betroffenen Seiten,
Einstellungen und – beim Breiten-Durchlauf – den Breitenbereichen. Bildschärfe steht als Hinweis getrennt,
ebenso Einstellungen mit „extrem: true“ (z. B. sehr große Systemschrift am Handy, unter der WCAG-Grenze).
"""
import glob
import json
import os
import re
import sys
from collections import defaultdict

ART = [
    ('fehler', 'Fehlermeldungen (PHP, Skript, Konsole, Netzwerk)'),
    ('ovf', 'Seite breiter als das Fenster'),
    ('edge', 'Teil ragt über den Bildschirmrand'),
    ('clip', 'Text abgeschnitten'),
    ('overlap', 'Text überdeckt Text'),
    ('fenster', 'Menü, Suche, Schnellkontakt, Chat, Rückruf'),
    ('hidden', 'Bleibt mit Effekten unsichtbar'),
    ('taps', 'Tippfläche kleiner als 24 px'),
    ('img', 'Bilder'),
]
META = {'cfg', 'note', 'extrem', 'w', 'h', 'dpr', 'u'}


def laden(ordner):
    zeilen = []
    for f in sorted(glob.glob(os.path.join(ordner, 'teil*.jsonl'))):
        with open(f, encoding='utf-8') as fh:
            for z in fh:
                z = z.strip()
                if z:
                    zeilen.append(json.loads(z))
    teile = len(glob.glob(os.path.join(ordner, 'teil*.jsonl')))
    fertig = len(glob.glob(os.path.join(ordner, 'teil*.fertig')))
    return zeilen, teile, fertig


def schluessel(text):
    # Zitierte Texte und Zahlen zählen nicht: derselbe Baustein mit anderem Inhalt ist derselbe Fund.
    t = re.sub(r'„[^“]*“', '„…“', text)
    return re.sub(r'\d+(?:[.,…]\d+)*', '#', t)


def bereiche(werte):
    w = sorted(set(werte))
    if not w:
        return ''
    out, a, b = [], w[0], w[0]
    for x in w[1:]:
        if x - b <= 40:
            b = x
        else:
            out.append((a, b))
            a = b = x
    out.append((a, b))
    return ', '.join(f'{a}' if a == b else f'{a}–{b}' for a, b in out) + ' px'


def gruppieren(zeilen):
    g = defaultdict(lambda: {'seiten': set(), 'cfg': set(), 'breiten': [], 'beispiel': '', 'extrem': True, 'n': 0})
    for z in zeilen:
        for art, _ in ART:
            for eintrag in z.get(art) or []:
                text = eintrag if isinstance(eintrag, str) else json.dumps(eintrag, ensure_ascii=False)
                k = (art, schluessel(text))
                e = g[k]
                e['n'] += 1
                e['seiten'].add(z['u'])
                if z['cfg'] == 'breiten':
                    e['breiten'].append(z['w'])
                    e['extrem'] = False
                else:
                    e['cfg'].add(z['cfg'])
                    if not z.get('extrem'):
                        e['extrem'] = False
                if not e['beispiel']:
                    e['beispiel'] = text
    return g


def liste(s, n=8):
    s = sorted(s)
    return ', '.join(s[:n]) + (f' und {len(s) - n} weitere' if len(s) > n else '')


def bericht(ordner):
    zeilen, teile, fertig = laden(ordner)
    seiten = {z['u'] for z in zeilen}
    cfgs = {z['cfg'] for z in zeilen}
    g = gruppieren(zeilen)
    print(f'# Skalierungs-Prüfung: {ordner}')
    print()
    print(f'{len(seiten)} Seiten, {len(cfgs)} Einstellungen, {len(zeilen)} Messungen, {fertig} von {teile} Teilen fertig.')
    print()
    teile_out = [('Funde', lambda a, e: a != 'img' and not e['extrem']),
                 ('Grenzfälle (Einstellungen jenseits der WCAG-Anforderung)', lambda a, e: a != 'img' and e['extrem']),
                 ('Hinweise zur Bildschärfe', lambda a, e: a == 'img')]
    for titel, passt in teile_out:
        treffer = [(k, e) for k, e in g.items() if passt(k[0], e)]
        print(f'## {titel} ({len(treffer)})')
        print()
        if not treffer:
            print('Keine.')
            print()
            continue
        for art, name in ART:
            gruppe = sorted([(k, e) for k, e in treffer if k[0] == art], key=lambda x: (-len(x[1]['seiten']), x[0][1]))
            if not gruppe:
                continue
            print(f'### {name}')
            print()
            for k, e in gruppe:
                print(f'- {e["beispiel"]}')
                print(f'  - Seiten ({len(e["seiten"])}): {liste(e["seiten"])}')
                if e['cfg']:
                    print(f'  - Einstellungen: {liste(e["cfg"], 12)}')
                if e['breiten']:
                    print(f'  - Breiten-Durchlauf: {bereiche(e["breiten"])}')
            print()
    return g


def vergleich(a, b):
    ga = gruppieren(laden(a)[0])
    gb = gruppieren(laden(b)[0])
    nur_a = sorted(set(ga) - set(gb))
    nur_b = sorted(set(gb) - set(ga))
    print(f'## Vergleich {a} ↔ {b}')
    print()
    print(f'Gleich in beiden: {len(set(ga) & set(gb))} Gruppen. Nur im ersten: {len(nur_a)}. Nur im zweiten: {len(nur_b)}.')
    print()
    for titel, ks, g in (('Nur im ersten Lauf', nur_a, ga), ('Nur im zweiten Lauf', nur_b, gb)):
        if ks:
            print(f'### {titel}')
            print()
            for k in ks:
                e = g[k]
                print(f'- [{k[0]}] {e["beispiel"]} – {liste(e["seiten"], 4)}; {liste(e["cfg"], 6) or bereiche(e["breiten"])}')
            print()


if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(__doc__)
        sys.exit(1)
    bericht(sys.argv[1])
    if len(sys.argv) > 2:
        vergleich(sys.argv[1], sys.argv[2])
