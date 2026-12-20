"""Bilder der Website verkleinern: AVIF und WebP in mehreren Breiten, dazu bilder.json.

Aufruf (einmalig bzw. wenn ein Bild dazukommt; braucht Python 3 mit Pillow):

    python3 website/werkzeug/bilder.py <Ordner mit den Originalen>
    python3 website/werkzeug/bilder.py <Ordner mit den Originalen> held-winter winterdienst   # nur diese Bilder

Die Originale (oft mehrere MB große PNG-Dateien aus WordPress) bleiben außerhalb
des Repositorys. Ins Repository kommen nur die fertigen Dateien in website/bilder/
und bilder.json mit Breite und Höhe (für width/height im HTML, damit nichts springt).
Ein neues Bild: unten in BILDER eintragen und das Skript laufen lassen.
"""
import json
import os
import sys

from PIL import Image, ImageOps

ZIEL = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'bilder')

# Name: (Datei im Ordner der Originale, Breiten, Zuschnitt als Seitenverhältnis B/H oder None, Ausrichtung des Zuschnitts 0..1 senkrecht)
# Name: (Datei im Ordner der Originale, Breiten, Zuschnitt als Seitenverhältnis B/H oder None,
#        Ausrichtung des Zuschnitts 0..1 senkrecht[, AVIF-Qualität[, Rand abschneiden (links, oben, rechts, unten) in Pixeln]])
# „held-…“ sind die großen Fotos oben auf den Seiten (über die ganze Breite, wie auf der bisherigen Website).
BILDER = {
    # Original hat einen grauen Rahmen und unten links ein Stück Logo: vorher abschneiden
    'held-start': ('Design-ohne-Titel-3.png', [768, 1280, 1920], 16 / 9, 0.3, 42, (100, 50, 3340, 1800)),
    'held-wischen': ('iStock-1191081847-scaled.jpg', [640, 1024, 1600, 1920], 16 / 10, 0.55, 46),
    'held-leistungen': ('Design-ohne-Titel-10.png', [768, 1280, 1920], 16 / 9, 0.4, 42),
    'held-team': ('Design-ohne-Titel-11.png', [768, 1280, 1920], 16 / 9, 0.3, 42),
    'held-kontakt': ('cropped-Kontaktieren-Sie-uns-gerne.png', [768, 1280, 1920], 16 / 9, 0.35, 42),
    'held-karriere': ('Kein-Titel-A5-Querformat.png', [768, 1280, 1920], 16 / 9, 0.5, 42),
    'held-glas': ('Design-ohne-Titel-10-1.png', [768, 1280, 1920], 16 / 9, 0.45, 42),
    'held-hausbetreuung': ('Design-ohne-Titel-31.png', [768, 1280, 1920], 16 / 9, 0.45, 42),
    'held-sonder': ('Design-ohne-Titel-9.png', [768, 1280, 1920], 16 / 9, 0.5, 42),
    'held-matten': ('20250826_0757_Hochwertige-Fussmatten-Dynamik_simple_compose_01k3jf5rmcfwstffw30fmxvmsc-1.png', [768, 1024], 16 / 9, 0.6, 46),
    'held-wasser': ('Ueahahahberschrift-hinzufuegen.png', [768, 1280, 1920], 16 / 9, 0.5, 42),
    'held-rasen': ('iStock-1264145990-scaled.jpg', [768, 1280, 1600], None, 0, 40),
    # Winterdienst oben: blauer Traktor mit Schneepflug nur vorne (Räumschild Cleanos-grün) auf einer verschneiten
    # Waldstraße bei Schneefall. Mit KI erzeugt (RealVisXL V5.0 auf Basis von Stable Diffusion XL, Seed 77; Lizenz
    # CreativeML Open RAIL++-M: gewerbliche Nutzung erlaubt, keine Namensnennung nötig). Danach Räumschild von
    # Orange umgefärbt, Auto im Hintergrund, Aufkleber und Fantasie-Emblem entfernt, zweiten Scheinwerfer ergänzt
    # (gespiegelt) und auf 1920 px vergrößert.
    'held-winter': ('ki-winterdienst.png', [768, 1280, 1920], 16 / 9, 0.5, 42),
    'unterhaltsreinigung': ('Design-ohne-Titel-9-1.png', [480, 800, 1200], 3 / 2, 0.5),
    'glasreinigung': ('Design-ohne-Titel-22.png', [480, 800, 1200], 3 / 2, 0.4),
    'hausbetreuung': ('Design-ohne-Titel-31.png', [480, 800, 1200], 3 / 2, 0.45),
    'gruenflaechen': ('iStock-1264145990-scaled.jpg', [480, 800, 1200], 3 / 2, 0.6),
    'sonderreinigung': ('Kein-Titel-A5-Querformat-2.png', [480, 800, 1200], 3 / 2, 0.5),
    'fenster': ('Kein-Titel-A5-Querformat-1.png', [480, 800, 1200], 3 / 2, 0.45),
    'matten': ('cropped-b392720d-5a28-44e6-b18b-8d469657dd11.png', [480, 800, 1000], 3 / 2, 0.6),
    'team': ('Design-ohne-Titel-11.png', [480, 800, 1200], 3 / 2, 0.35),
    # Winterdienst Karte und Abschnitt: frei von Pexels (Pexels-Lizenz: gewerbliche Nutzung erlaubt, ohne Namensnennung)
    # https://www.pexels.com/photo/man-removing-snow-with-snow-blower-4325328/ (Александр Коновалов)
    'winterdienst': ('pexels-4325328-schneefraese.jpg', [480, 800, 1200], 3 / 2, 0.5),
    'raphael-wodnar': ('WhatsApp-Image-2021-08-23-at-13.32.51-1.jpeg', [240, 480, 680], 4 / 5, 0.25),
    'eva-sturm': ('cropped-Eva_Sturm_Cleanos_GmbH.png', [240, 480, 680], 4 / 5, 0.25),
    'meisterbetrieb': ('cropped-Design-ohne-Titel-6.png', [140, 280, 420, 560], None, 0),
    'innung': ('cropped-Design-ohne-Titel-5.png', [140, 280, 420, 560], None, 0),
}

# Kopffotos am Handy hochkant: Dort ist von einem Querformat-Foto nur ein schmaler Streifen zu sehen
# (object-fit: cover). Statt des ganzen Fotos in 1920 px bekommen Handys im Hochformat einen quadratischen
# Ausschnitt desselben Fotos, nur halb so groß. Der Ausschnitt liegt so, dass mit derselben object-position
# genau dasselbe zu sehen ist wie bisher: links = Fokus × (Breite − Höhe).
# Fokus = Prozent von links (wie .fokus-70 usw. in stil.css); ohne Eintrag 50 (Mitte).
HOCHKANT_FOKUS = {'held-wasser': 100, 'held-kontakt': 85, 'held-hausbetreuung': 80, 'held-leistungen': 70, 'held-winter': 57}
# nicht oben auf den Seiten, sondern im Fuß (dort quer)
OHNE_HOCHKANT = {'held-rasen'}


def zuschneiden(im, verhaeltnis, oben):
    if not verhaeltnis:
        return im
    b, h = im.size
    if b / h > verhaeltnis:  # zu breit: seitlich mittig kürzen
        nb = round(h * verhaeltnis)
        x = (b - nb) // 2
        return im.crop((x, 0, x + nb, h))
    nh = round(b / verhaeltnis)
    y = round((h - nh) * oben)
    return im.crop((0, y, b, y + nh))


def oeffnen(quelle, datei, rest):
    """Original laden, Rand abschneiden, mit Transparenz als RGBA, sonst RGB (wie in main)."""
    im = ImageOps.exif_transpose(Image.open(os.path.join(quelle, datei)))
    if len(rest) > 1:
        im = im.crop(rest[1])
    transparent = im.mode in ('RGBA', 'LA', 'P') and 'transparency' in im.info or im.mode in ('RGBA', 'LA')
    return im.convert('RGBA' if transparent else 'RGB')


def hochkant(quelle, nur=None, info=None):
    """Quadratische Ausschnitte der Kopffotos für Handys im Hochformat: <name>-hoch-<breite>.avif/.webp.

    Breiten: 720 und die Höhe des größten Querformats (meist 1080), damit die Schärfe gleich bleibt.
    Nur diesen Schritt ausführen (die übrigen Bilder bleiben unverändert):
    python3 -c "import sys; sys.path.insert(0, 'website/werkzeug'); import bilder; bilder.hochkant('<Ordner>')"
    """
    pfad = os.path.join(ZIEL, 'bilder.json')
    eigen = info is None
    if eigen:
        with open(pfad, encoding='utf-8') as f:
            info = json.load(f)
    for name, (datei, breiten, verhaeltnis, oben, *rest) in BILDER.items():
        if not name.startswith('held-') or name in OHNE_HOCHKANT or (nur and name not in nur):
            continue
        qualitaet = rest[0] if rest else 52
        im = zuschneiden(oeffnen(quelle, datei, rest), verhaeltnis, oben)
        b, h = im.size
        fokus = HOCHKANT_FOKUS.get(name, 50)
        links = round(fokus / 100 * (b - h))
        quadrat = im.crop((links, 0, links + h, h))
        groesste = min(max(breiten), b)
        hoehe = round(h * groesste / b)
        hoch = sorted({min(720, hoehe), hoehe})
        for s in hoch:
            k = quadrat.resize((s, s), Image.LANCZOS)
            k.save(os.path.join(ZIEL, f'{name}-hoch-{s}.avif'), quality=qualitaet, speed=4)
            k.save(os.path.join(ZIEL, f'{name}-hoch-{s}.webp'), quality=64, method=6)
        info[name]['hoch'] = {'breiten': hoch, 'fokus': fokus}
        print(name, 'hochkant', hoch, 'Fokus', fokus)
    if eigen:
        with open(pfad, 'w', encoding='utf-8') as f:
            json.dump(info, f, ensure_ascii=False, indent=2)
            f.write('\n')


def teilenbilder(quelle, nur=None):
    """Vorschaubilder beim Teilen (WhatsApp, Facebook, LinkedIn): 1200 × 630, JPEG.

    teilen.jpg aus dem Startfoto, dazu teilen-<name>.jpg aus dem Foto oben auf jeder Seite
    (held-glas → teilen-glas.jpg). Nur diesen Schritt ausführen:
    python3 -c "import sys; sys.path.insert(0, 'website/werkzeug'); import bilder; bilder.teilenbilder('<Ordner>')"
    """
    for name, (datei, _breiten, _verhaeltnis, oben, *rest) in BILDER.items():
        if not name.startswith('held-') or name == 'held-rasen' or (nur and name not in nur):
            continue
        im = ImageOps.exif_transpose(Image.open(os.path.join(quelle, datei)))
        if len(rest) > 1:
            im = im.crop(rest[1])
        og = zuschneiden(im.convert('RGB'), 1200 / 630, oben).resize((1200, 630), Image.LANCZOS)
        ziel = 'teilen.jpg' if name == 'held-start' else f'teilen-{name[5:]}.jpg'
        og.save(os.path.join(ZIEL, ziel), quality=78, optimize=True, progressive=True)
        print(ziel)


def main(quelle, nur=None):
    """Alle Bilder erzeugen oder nur die in `nur` genannten (bilder.json wird dann ergänzt, Logo und Symbole bleiben)."""
    os.makedirs(ZIEL, exist_ok=True)
    info = {}
    if nur:
        unbekannt = [n for n in nur if n not in BILDER]
        if unbekannt:
            sys.exit(f'Unbekannte Bilder: {", ".join(unbekannt)} (in BILDER eintragen)')
        with open(os.path.join(ZIEL, 'bilder.json'), encoding='utf-8') as f:
            info = json.load(f)
    for name, (datei, breiten, verhaeltnis, oben, *rest) in BILDER.items():
        if nur and name not in nur:
            continue
        qualitaet = rest[0] if rest else 52
        im = zuschneiden(oeffnen(quelle, datei, rest), verhaeltnis, oben)
        groessen = []
        for b in breiten:
            if b > im.size[0]:
                b = im.size[0]
            h = round(im.size[1] * b / im.size[0])
            k = im.resize((b, h), Image.LANCZOS)
            k.save(os.path.join(ZIEL, f'{name}-{b}.avif'), quality=qualitaet, speed=4)
            k.save(os.path.join(ZIEL, f'{name}-{b}.webp'), quality=64 if name.startswith('held-') else 74, method=6)
            groessen.append(b)
        info[name] = {'breiten': sorted(set(groessen)), 'verhaeltnis': [im.size[0], im.size[1]]}
        print(name, im.size, groessen)

    if nur:
        teilenbilder(quelle, nur)
        hochkant(quelle, nur, info)
        with open(os.path.join(ZIEL, 'bilder.json'), 'w', encoding='utf-8') as f:
            json.dump({n: info[n] for n in [*BILDER, 'logo'] if n in info}, f, ensure_ascii=False, indent=2)
            f.write('\n')
        return

    # Logo wie auf der bisherigen Website: ganz, mit Dach, Tropfen und Unterzeile „Gebäudereinigung | Facility Service“
    logo = Image.open(os.path.join(os.path.dirname(ZIEL), '..', 'assets', 'cleanos-logo.png')).convert('RGBA')
    for b in (240, 480):
        h = round(logo.size[1] * b / logo.size[0])
        k = logo.resize((b, h), Image.LANCZOS)
        # wenige Flächenfarben: als PNG mit 128 Farben viel kleiner als WebP (rund 6 bzw. 15 KB), ohne sichtbaren Unterschied
        k.quantize(128, method=Image.Quantize.FASTOCTREE).save(os.path.join(ZIEL, f'logo-{b}.png'), optimize=True)
    info['logo'] = {'breiten': [240, 480], 'verhaeltnis': list(logo.size), 'nurPng': True}

    teilenbilder(quelle)
    hochkant(quelle, None, info)

    # Symbole: favicon.ico (16, 32, 48) und Symbol für Apple-Geräte aus dem App-Symbol
    assets = os.path.join(os.path.dirname(ZIEL), '..', 'assets')
    Image.open(os.path.join(assets, 'cleanos-app-192.png')).convert('RGBA').save(os.path.join(ZIEL, 'favicon.ico'), sizes=[(16, 16), (32, 32), (48, 48)])
    Image.open(os.path.join(assets, 'cleanos-apple-touch.png')).save(os.path.join(ZIEL, 'apple-touch-icon.png'), optimize=True)
    Image.open(os.path.join(assets, 'cleanos-app-192.png')).save(os.path.join(ZIEL, 'icon-192.png'), optimize=True)

    with open(os.path.join(ZIEL, 'bilder.json'), 'w', encoding='utf-8') as f:
        json.dump(info, f, ensure_ascii=False, indent=2)
        f.write('\n')


if __name__ == '__main__':
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2:] or None)
