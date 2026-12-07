"""Bilder der Website verkleinern: AVIF und WebP in mehreren Breiten, dazu bilder.json.

Aufruf (einmalig bzw. wenn ein Bild dazukommt; braucht Python 3 mit Pillow):

    python3 website/werkzeug/bilder.py <Ordner mit den Originalen>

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
BILDER = {
    'start': ('iStock-1191081847-scaled.jpg', [640, 1024, 1600], 16 / 10, 0.55),
    'unterhaltsreinigung': ('Design-ohne-Titel-9-1.png', [480, 800, 1200], 3 / 2, 0.5),
    'glasreinigung': ('Design-ohne-Titel-22.png', [480, 800, 1200], 3 / 2, 0.4),
    'hausbetreuung': ('Design-ohne-Titel-31.png', [480, 800, 1200], 3 / 2, 0.45),
    'gruenflaechen': ('iStock-1264145990-scaled.jpg', [480, 800, 1200], 3 / 2, 0.6),
    'sonderreinigung': ('Kein-Titel-A5-Querformat-2.png', [480, 800, 1200], 3 / 2, 0.5),
    'fenster': ('Kein-Titel-A5-Querformat-1.png', [480, 800, 1200], 3 / 2, 0.45),
    'matten': ('cropped-b392720d-5a28-44e6-b18b-8d469657dd11.png', [480, 800], 3 / 2, 0.6),
    'team': ('Design-ohne-Titel-11.png', [480, 800, 1200], 3 / 2, 0.35),
    'raphael-wodnar': ('WhatsApp-Image-2021-08-23-at-13.32.51-1.jpeg', [240, 480], 4 / 5, 0.25),
    'eva-sturm': ('cropped-Eva_Sturm_Cleanos_GmbH.png', [240, 480], 4 / 5, 0.25),
    'meisterbetrieb': ('cropped-Design-ohne-Titel-6.png', [120, 240], None, 0),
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


def main(quelle):
    os.makedirs(ZIEL, exist_ok=True)
    info = {}
    for name, (datei, breiten, verhaeltnis, oben) in BILDER.items():
        im = Image.open(os.path.join(quelle, datei))
        im = ImageOps.exif_transpose(im)
        transparent = im.mode in ('RGBA', 'LA', 'P') and 'transparency' in im.info or im.mode in ('RGBA', 'LA')
        im = im.convert('RGBA' if transparent else 'RGB')
        im = zuschneiden(im, verhaeltnis, oben)
        groessen = []
        for b in breiten:
            if b > im.size[0]:
                b = im.size[0]
            h = round(im.size[1] * b / im.size[0])
            k = im.resize((b, h), Image.LANCZOS)
            k.save(os.path.join(ZIEL, f'{name}-{b}.avif'), quality=52, speed=4)
            k.save(os.path.join(ZIEL, f'{name}-{b}.webp'), quality=74, method=6)
            groessen.append(b)
        info[name] = {'breiten': sorted(set(groessen)), 'verhaeltnis': [im.size[0], im.size[1]]}
        print(name, im.size, groessen)

    # Logo: oben ohne Unterzeile (für die Kopfzeile), dazu das ganze Logo (Fußzeile, Teilen)
    logo = Image.open(os.path.join(os.path.dirname(ZIEL), '..', 'assets', 'cleanos-logo.png')).convert('RGBA')
    kopf = logo.crop((0, 0, logo.size[0], 336))
    for b in (150, 300):
        h = round(kopf.size[1] * b / kopf.size[0])
        k = kopf.resize((b, h), Image.LANCZOS)
        k.save(os.path.join(ZIEL, f'logo-{b}.webp'), quality=90, method=6)
    info['logo'] = {'breiten': [150, 300], 'verhaeltnis': list(kopf.size), 'nurWebp': True}
    for b in (220, 440):
        h = round(logo.size[1] * b / logo.size[0])
        k = logo.resize((b, h), Image.LANCZOS)
        k.save(os.path.join(ZIEL, f'logo-ganz-{b}.webp'), quality=90, method=6)
        if b == 440:  # für Suchmaschinen (strukturierte Daten) zusätzlich als PNG
            k.save(os.path.join(ZIEL, f'logo-ganz-{b}.png'), optimize=True)
    info['logo-ganz'] = {'breiten': [220, 440], 'verhaeltnis': list(logo.size), 'nurWebp': True}

    # Vorschaubild beim Teilen (WhatsApp, Facebook, LinkedIn): 1200 × 630, JPEG
    og = zuschneiden(Image.open(os.path.join(quelle, BILDER['start'][0])).convert('RGB'), 1200 / 630, 0.55).resize((1200, 630), Image.LANCZOS)
    og.save(os.path.join(ZIEL, 'teilen.jpg'), quality=78, optimize=True, progressive=True)

    # Symbole: favicon.ico (16, 32, 48) und Symbol für Apple-Geräte aus dem App-Symbol
    assets = os.path.join(os.path.dirname(ZIEL), '..', 'assets')
    Image.open(os.path.join(assets, 'cleanos-app-192.png')).convert('RGBA').save(os.path.join(ZIEL, 'favicon.ico'), sizes=[(16, 16), (32, 32), (48, 48)])
    Image.open(os.path.join(assets, 'cleanos-apple-touch.png')).save(os.path.join(ZIEL, 'apple-touch-icon.png'), optimize=True)
    Image.open(os.path.join(assets, 'cleanos-app-192.png')).save(os.path.join(ZIEL, 'icon-192.png'), optimize=True)

    with open(os.path.join(ZIEL, 'bilder.json'), 'w', encoding='utf-8') as f:
        json.dump(info, f, ensure_ascii=False, indent=2)
        f.write('\n')


if __name__ == '__main__':
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    main(sys.argv[1])
