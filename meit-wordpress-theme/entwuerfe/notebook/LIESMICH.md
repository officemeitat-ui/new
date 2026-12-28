# Entwurf: Notebook, das sich beim Scrollen zerlegt

Nur ein Entwurf, nicht Teil des Themes und nicht im ZIP. Gedacht für die Seite Hardware-Verkauf.

- `tex.py`, `nb.py`: eigenes 3D-Modell (Blender-Modul `bpy`), rendert jedes Bauteil einzeln: `python nb.py 1600 48 schirm,deck,platine,akku,boden,ssd`
- `bild.py`: schneidet zu, erzeugt `nb-*.webp` und `fertig.html`
- `entwurf.css`, `entwurf.js`: Abschnitt und Scroll-Steuerung
- `shot.js`: setzt den Entwurf lokal in die Seite ein und macht Bildschirmfotos

Vor dem Einbau offen: Bildschirme mit wenig Höhe (Abstand Titel/Liste, Kopfzeile über dem Gerät), Schalter „Animationen aus“, ohne JavaScript, Druck.
