# Notebook, das sich beim Scrollen zerlegt

Eingebaut als Block `meit/geraet` auf der Seite Hardware-Verkauf: `meit/inc/geraet.php`, `meit/assets/css/geraet.css`, `meit/assets/js/geraet.js`, Bilder in `meit/assets/img/geraet/`. Dort weiterarbeiten, nicht hier.

In diesem Ordner liegen das Modell und der ursprüngliche Entwurf:

- `tex.py`, `nb.py`: eigenes 3D-Modell (Blender-Modul `bpy`), rendert jedes Bauteil einzeln: `python nb.py 1600 48 schirm,deck,platine,akku,boden,ssd`
- `bild.py`: schneidet zu, erzeugt `nb-*.webp` und `fertig.html`
- `entwurf.html`, `entwurf.css`, `entwurf.js`, `shot.js`: Entwurf vor dem Einbau

Beim Einbau erledigt: Bildschirme mit wenig Höhe, Schalter „Animationen aus“, ohne JavaScript, Druck.
