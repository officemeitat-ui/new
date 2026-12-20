# Prüf-Werkzeuge (QA) für WordPress-Themes

Mit diesen Skripten wurde das ME-IT-Theme vor jedem Release geprüft. Sie sind allgemein gehalten und
funktionieren für jedes Theme. Nur einzelne Zeilen kennen ME-IT-Klassen (z. B. das Intro `meitIntro`);
für ein neues Projekt diese Stellen anpassen.

Alle Skripte lesen die Adresse der Testseite aus `BASE` (Standard `http://localhost:8890`).

## Lokale Testseite (ohne MySQL)

```bash
# 1. WordPress + SQLite-Plugin
mkdir wp && cd wp && curl -sL https://wordpress.org/latest.tar.gz | tar xz --strip-components=1
curl -sL -o /tmp/sqlite.zip https://github.com/WordPress/sqlite-database-integration/archive/refs/heads/main.zip
unzip -q /tmp/sqlite.zip -d wp-content/plugins/
cp wp-content/plugins/sqlite-database-integration-main/db.copy wp-content/db.php
# in wp-content/db.php die Platzhalter {SQLITE_IMPLEMENTATION_FOLDER_PATH} und {SQLITE_PLUGIN} ersetzen

# 2. wp-config.php (Auszug)
#   define( 'DB_DIR', __DIR__ . '/wp-content/database/' ); define( 'DB_FILE', '.ht.sqlite' );
#   define( 'WP_HOME', 'http://localhost:8890' ); define( 'WP_SITEURL', 'http://localhost:8890' );
#   define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', __DIR__ . '/debug.log' );

# 3. Server wie ein echtes Hosting (gzip, Cache-Header) starten
PHP_CLI_SERVER_WORKERS=6 php -S localhost:8890 -t wp qa-werkzeuge/router-gzip.php
```

Dann im Browser installieren (Benutzer z. B. `admin`/`admin` – **nur lokal!**) und das Theme verlinken:
`ln -s /pfad/zum/theme wp/wp-content/themes/<theme>`.

Praktisch ist ein Muss-Plugin `wp-content/mu-plugins/lokal.php`, das Mails in eine Datei schreibt statt sie zu senden:

```php
<?php
add_filter( 'pre_wp_mail', function ( $null, $atts ) {
	file_put_contents( WP_CONTENT_DIR . '/mail.log', json_encode( $atts, JSON_UNESCAPED_UNICODE ) . "\n", FILE_APPEND );
	return true;
}, 10, 2 );
```

## Die Werkzeuge

| Datei | Prüft | Aufruf |
|---|---|---|
| `audit.js` | Kontrast jedes Textes gegen seinen tatsächlichen Hintergrund, nie eingeblendete Inhalte, seitlicher Überlauf, zu kleine Tippflächen | `node audit.js pfade.txt ergebnis.json both` |
| `seoaudit.py` | Titel, Beschreibung (Länge, abgeschnitten?), genau eine H1, Überschriften-Reihenfolge, Alt-Texte, Canonical, JSON-LD gültig, interne Links (404), Sprungziele | `no_proxy=localhost python3 -I seoaudit.py pfade.txt` |
| `imgscale.js` + `imgscale_report.py` | Bildschärfe (Bildpunkte je Anzeigepunkt × Pixeldichte), Verzerrung, Zuschnitt, geladene Größe, kleinste Schrift in SVG-Grafiken | `node imgscale.js pfade.txt bilder.json both` → `python3 imgscale_report.py bilder.json` |
| `overflow.js` | Seitliches Scrollen am Handy (360 und 390 px), welche Elemente über den Rand ragen | `node overflow.js / /kontakt/ …` |
| `ueberstand.js` | Angeschnittene Inhalte am Handy (320 und 390 px, hell und dunkel): Elemente über dem Bildschirmrand, auch wenn kein seitliches Scrollen entsteht; dazu herausgezoomte Seiten | `node ueberstand.js seiten.txt` |
| `skalierung.js` | Jede Seite in vielen Skalierungen: Handys hoch und quer (320–430 px), Tablets, PC von 1024 bis 4K, Browser-Zoom 50–400 %, Windows-Skalierung 125/150 %, große Systemschrift (20/24 px), WCAG-Textabstände, dunkle Ansicht und Effekte an; dazu ein Breiten-Durchlauf am PC von 320 bis 2560 px mit jeder Bruchstelle der Stylesheets ±1 px. Meldet seitliches Scrollen, Teile über dem Rand, abgeschnittenen und überdeckten Text, unscharfe oder verzerrte Bilder, zu kleine Tippflächen, mit Effekten unsichtbar bleibende Inhalte, nicht erreichbare Einträge in Menü, Suche, Schnellkontakt, Chat und Rückruf sowie Fehlermeldungen. In mehreren Teilen parallel startbar | `node skalierung.js seiten.txt ausgabe/ 1/4` (… bis `4/4`), nur bestimmte Einstellungen: `nur=h320,breiten` |
| `skalierung_bericht.py` | Fasst die Funde von `skalierung.js` zusammen (gleiche Funde zusammengelegt, mit Seiten, Einstellungen, Breitenbereichen) und vergleicht zwei Läufe | `python3 skalierung_bericht.py ausgabe/ [ausgabe2/]` |
| `pageshots.js` | Scrollt die Seite durch (Effekte auslösen) und fotografiert sie in Bildschirm-Abschnitten; meldet JS-Fehler | `node pageshots.js <url> <ordner> mobile\|desktop` |
| `validate.js` | Öffnet Beiträge im Block-Editor und meldet ungültige Blöcke („Dieser Block enthält unerwarteten Inhalt“) | `node validate.js "" 12 15 18` (Beitrags-IDs) |
| `lighthouse.sh` | Lighthouse Mobil: Performance, Barrierefreiheit, Best Practices, SEO, LCP, CLS, TBT | `./lighthouse.sh pfade.txt lh-ergebnis` |
| `hauptfaden.js` | Seitenaufbau am Handy mit gedrosseltem Prozessor: lange Aufgaben (über 50 ms), Skript-Stellen, die eine Zwischenberechnung von Stil oder Layout erzwingen (mit Zeilennummer), und die Auslöser großer Stil-Neuberechnungen. Ergänzt Lighthouse, das nur die Summe (TBT) nennt | `node hauptfaden.js /edr-mdr-soc/` |
| `ruhe.js` | Ruhezustand: Was rechnet der Browser 4 Sekunden lang, wenn niemand etwas tut (Stil, Layout, Zeichnen, Skript), und welche Animation löst es aus? Wahlweise an einer Scroll-Position und in PC-Breite | `WAIT=13000 node ruhe.js / 1 3000` |
| `schleifen.js` | Endlosschleifen beim Scrollen (Handy und PC, hinunter und wieder hinauf): Bleibt eine angehaltene Schleife im Bild stehen? Läuft eine weiter, obwohl ihr Abschnitt weit außerhalb liegt? Dazu Skriptfehler | `node schleifen.js pfade.txt` |
| `export_static.py` | Statische HTML-Vorschau der ganzen Seite (zum Verschicken als ZIP, öffnet ohne Server) | `python3 -I export_static.py pfade.txt vorschau/` |
| `filetest-page.js` | Prüft eine exportierte Seite offline: JS-Fehler, kaputte Bilder, fehlende Link-Ziele | `node filetest-page.js /abs/pfad/index.html bild.png` |
| `dark_css.py` + `dark-hand.css` | **Erzeugt** die dunkle Ansicht: rechnet in allen Stildateien Hintergründe, Schrift, Rahmen und Variablen auf Dunkel um und schreibt je Datei eine Ergänzung nach `meit/assets/css/dark/` (Regeln mit `:where(html[data-scheme="dark"])`, also ohne zusätzliches Gewicht, nur am Bildschirm). Hand-Regeln aus `dark-hand.css` landen in `dark/basis.css`. Nach jeder CSS-Änderung neu laufen lassen | `pip install tinycss2 && python3 dark_css.py` |
| `router-gzip.php` | Router für `php -S`: gzip und Cache-Header wie bei einem echten Hosting (sonst sind Lighthouse-Werte zu schlecht) | siehe oben |
| `import-lokal.php` | Ruft den Theme-Importer ohne Browser auf – **ohne angemeldeten Benutzer**, also mit dem Inhaltsfilter (kses), der bei manchen Hostings auch für Admins gilt | `WPROOT=/pfad/wp php import-lokal.php` |

`audit.js` und `pageshots.js` prüfen mit `SCHEME=dark` (bzw. `SCHEME=light`) die gewählte Ansicht des Hell/Dunkel-Schalters,
z. B. `SCHEME=dark node audit.js pfade.txt dunkel.json both`.

`pfade.txt` enthält einen Pfad pro Zeile (`/`, `/leistungen/`, `/kontakt/` …).
Die aktuelle Liste aller Seiten bekommt man z. B. aus der Sitemap: `curl -s $BASE/wp-sitemap-pages-1.xml`.

## Wichtige Hinweise

- **Ergebnisse immer mit einem Screenshot gegenprüfen.** Ein Messwert kann auch ein Messfehler sein (z. B. Text in einer
  Animation, die gerade erst einblendet). Erst wenn das Bild den Fehler zeigt, wird repariert.
- Am Handy mit `isMobile`/`hasTouch` testen – sonst greifen Touch-Regeln nicht.
- Für Seiten im Internet über einen Proxy: `chromium.launch({ proxy: { server: process.env.HTTPS_PROXY } })`.
  **Nie** Zertifikatsfehler ignorieren (`ignoreHTTPSErrors`).
- Screenshots für Menschen mit `deviceScaleFactor: 2`, für eigene Prüfungen reicht 1.
