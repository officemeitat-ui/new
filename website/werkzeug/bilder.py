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
    'held-wischen': ('iStock-1191081847-scaled.jpg', [640, 1024, 1600], 16 / 10, 0.55, 46),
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
    # Winterdienst oben: Kompakttraktor mit Räumschild und Streuer, Fahrer mit Warnweste (Oldenburg), Jacek Rużyczka,
    # CC BY-SA 4.0 (Nachweis siehe NACHWEISE). Vorlage: 1920-px-Fassung von Wikimedia Commons, bearbeitet (OpenCV):
    # Logos und Aufkleber der Betreiberfirma, Kennzeichen, Wegweiser und Haltestellenschild entfernt (mit Struktur aus
    # der Nachbarschaft), entrauscht und Hintergrund rund um den Traktor weichgezeichnet – sonst über 150 KB.
    'held-winter': ('commons-oldenburg-johndeere-bearbeitet.png', [768, 1280, 1920], 16 / 9, 1.0, 42),
    'unterhaltsreinigung': ('Design-ohne-Titel-9-1.png', [480, 800, 1200], 3 / 2, 0.5),
    'glasreinigung': ('Design-ohne-Titel-22.png', [480, 800, 1200], 3 / 2, 0.4),
    'hausbetreuung': ('Design-ohne-Titel-31.png', [480, 800, 1200], 3 / 2, 0.45),
    'gruenflaechen': ('iStock-1264145990-scaled.jpg', [480, 800, 1200], 3 / 2, 0.6),
    'sonderreinigung': ('Kein-Titel-A5-Querformat-2.png', [480, 800, 1200], 3 / 2, 0.5),
    'fenster': ('Kein-Titel-A5-Querformat-1.png', [480, 800, 1200], 3 / 2, 0.45),
    'matten': ('cropped-b392720d-5a28-44e6-b18b-8d469657dd11.png', [480, 800], 3 / 2, 0.6),
    'team': ('Design-ohne-Titel-11.png', [480, 800, 1200], 3 / 2, 0.35),
    # Winterdienst Karte und Abschnitt: frei von Pexels (Pexels-Lizenz: gewerbliche Nutzung erlaubt, ohne Namensnennung)
    # https://www.pexels.com/photo/man-removing-snow-with-snow-blower-4325328/ (Александр Коновалов)
    'winterdienst': ('pexels-4325328-schneefraese.jpg', [480, 800, 1200], 3 / 2, 0.5),
    'raphael-wodnar': ('WhatsApp-Image-2021-08-23-at-13.32.51-1.jpeg', [240, 480], 4 / 5, 0.25),
    'eva-sturm': ('cropped-Eva_Sturm_Cleanos_GmbH.png', [240, 480], 4 / 5, 0.25),
    'meisterbetrieb': ('cropped-Design-ohne-Titel-6.png', [140, 280], None, 0),
    'innung': ('cropped-Design-ohne-Titel-5.png', [140, 280], None, 0),
}

# Fotos mit Creative-Commons-Lizenz: Name, Lizenz und Quelle müssen genannt werden. Die Website zeigt den Nachweis
# klein am Foto oben und im Impressum (Bildnachweis); er landet mit dem Bild in bilder.json.
NACHWEISE = {
    'held-winter': {
        'autor': 'Jacek Rużyczka',
        'quelle': 'https://commons.wikimedia.org/wiki/File:John_Deere_3045R_Fa._Quathamer_Sturmtief_Tristan_Oldenburg_Stedinger_Stra%C3%9Fe.jpg',
        'lizenz': 'CC BY-SA 4.0',
        'lizenzLink': 'https://creativecommons.org/licenses/by-sa/4.0/deed.de',
        'thema': 'Kompakttraktor im Winterdienst (Oldenburg)',
        'bearbeitet': 'zugeschnitten, verkleinert, entrauscht, Hintergrund weichgezeichnet, Firmenlogos, Kennzeichen und Verkehrsschilder entfernt; die bearbeitete Fassung steht ebenfalls unter CC BY-SA 4.0',
    },
}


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
        im = Image.open(os.path.join(quelle, datei))
        im = ImageOps.exif_transpose(im)
        if len(rest) > 1:
            im = im.crop(rest[1])
        transparent = im.mode in ('RGBA', 'LA', 'P') and 'transparency' in im.info or im.mode in ('RGBA', 'LA')
        im = im.convert('RGBA' if transparent else 'RGB')
        im = zuschneiden(im, verhaeltnis, oben)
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
        if name in NACHWEISE:
            info[name]['nachweis'] = NACHWEISE[name]
        print(name, im.size, groessen)

    if nur:
        teilenbilder(quelle, nur)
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
