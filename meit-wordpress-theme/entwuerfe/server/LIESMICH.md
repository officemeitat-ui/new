# Server, der sich beim Scrollen zerlegt

Eingebaut als Block `meit/geraet` (Gerät „server“) auf der Seite Windows Server & Microsoft 365: Texte, Maße und Bewegung in `meit/inc/geraet.php`, Bilder in `meit/assets/img/geraet/`. Dort weiterarbeiten.

In diesem Ordner liegt das Modell:

- `sv.py`: 3D-Modell, übernimmt Materialien, Licht und Kamera aus `../notebook/nb.py`. Braucht das Blender-Modul `bpy` (gerendert mit 4.5.18, Python 3.11): `python sv.py 1600 48 boden,netzteil,platine,ram,luefter,laufwerke,wand,deckel`
- `bild.py`: schneidet zu, erzeugt `sv-*.webp` und `masse.json` (Maße für `geraet.php`): `python bild.py <Ordner mit r_*.png>`
