# ME-IT WordPress-Theme (www.meit.at)

Neues, eigenes WordPress-Theme für **www.meit.at** – ersetzt Colibri WP + Colibri Page Builder Pro.
Alle bisherigen Seiten sind mit **denselben Adressen (Slugs)** neu aufgebaut, dazu kommt die neue Angebotsseite
**EDR, MDR & SOC** (`/edr-mdr-soc/`).

- **Ordner:** [`meit/`](meit/) – das Theme selbst
- **Zum Hochladen:** `meit.zip` (wird mit `./build-zip.sh` aus dem Ordner erzeugt)

## Was drin ist

| Bereich | Umsetzung |
|---|---|
| Design | Dunkle Seitenköpfe in ME-IT-Türkis, Karten, Raster, Mega-Menü, Kontaktband, Fußzeile mit Firmendaten |
| Zoom-Effekte | Hintergrund zoomt beim Scrollen heran, Ken-Burns-Zoom auf Beitragsbildern, Inhalte blenden mit Zoom ein (gestaffelt), großes **Zoom-Statement** (Text zoomt beim Scrollen, Kreis öffnet sich), Seitenwechsel mit Zoom (View Transitions), 3D-Neigung im Seitenkopf, Lichtkegel auf Karten, Zahlen zählen hoch, Laufband |
| Rücksicht | Alle Effekte aus bei „Bewegung reduzieren“ im Betriebssystem oder per Schalter im Customizer; ohne JavaScript ist alles sofort sichtbar |
| SEO | Genau eine H1 je Seite, saubere Überschriften, Brotkrumen, strukturierte Daten (**LocalBusiness**, **Service**, **FAQPage**, **BreadcrumbList**), Meta-Beschreibung/Open Graph/Canonical als Fallback, keine doppelten Tags, wenn **All in One SEO** (oder Yoast, Rank Math, SEOPress) aktiv ist |
| Tempo | Selbst gehostete Schriften (keine Google-Server → DSGVO), 2 CSS- und 1 JS-Datei, kein jQuery, Vorab-Laden von Seiten beim Überfahren der Links, Animationen pausieren außerhalb des Bildschirms |
| Sicherheit | XML-RPC aus, keine WordPress-Version im Quelltext, Benutzernamen nicht über `?author=` auslesbar, keine Benutzer in der Sitemap |
| Inhalte | Alles aus normalen Gutenberg-Blöcken – im Editor frei bearbeitbar; eigene Block-Stile und Vorlagen unter „ME-IT“ |

**Messwerte lokal** (Lighthouse, Mobil, Testserver ohne Kompression/Cache): Performance 96–97, Barrierefreiheit 100,
Best Practices 100, SEO 100, Layout-Verschiebung (CLS) 0. Alle ~1.400 Blöcke der 19 Seiten öffnen im Editor ohne Fehler.

## Installation (zuerst auf Staging!)

1. **Sicherung** der Website machen (Dateien + Datenbank). Am besten zuerst auf einer Staging-Kopie testen.
2. **Design → Themes → Theme hinzufügen → Theme hochladen** → `meit.zip` → Installieren → **Aktivieren**.
3. **Design → ME-IT Inhalte**
   - Seiten anhaken (alle vorausgewählt).
   - **„Vorhandene Seiten mit dem neuen Inhalt überschreiben“** anhaken – sonst bleibt der alte Colibri-Inhalt stehen.
     Der alte Stand bleibt als **Revision** erhalten (Seite bearbeiten → Revisionen).
   - Menüs anlegen, Rechtstexte auf Vorlage „Rechtstext“ stellen, Startseite festlegen → **Inhalte einrichten**.
4. **Design → Customizer → ME-IT Firmendaten**: Telefon, Adresse, Öffnungszeiten, UID, Einzugsgebiet prüfen;
   Google-Unternehmensprofil, LinkedIn usw. eintragen (wird für Google verknüpft).
   Unter **ME-IT SEO & Effekte** lassen sich Effekte, Kontaktband und strukturierte Daten abschalten.
5. **Kontaktformular**: Ist Contact Form 7 aktiv, erscheint automatisch das erste Formular. Für ein bestimmtes Formular
   die ID im Customizer eintragen.
6. **All in One SEO**: Titel und Beschreibungen bleiben erhalten (gleiche Seiten-IDs). Für die neue Seite
   `/edr-mdr-soc/` Titel/Beschreibung in AIOSEO eintragen (Vorschläge stehen in den Seitenfeldern „ME-IT: Seitenkopf & SEO“).
7. Danach können **Colibri Page Builder Pro** und das Theme **Colibri WP** deaktiviert werden.

Per WP-CLI geht es auch: `wp meit import --overwrite` (oder `--pages=edr-mdr-soc,contact`, `--skip-menus`).

## Vor dem Livegang bitte prüfen

- **EDR/MDR/SOC-Seite** (`meit/content/page-edr-mdr-soc.php`): Der Text ist bewusst herstellerneutral. Bitte ergänzen bzw.
  bestätigen: welcher Partner/welches Produkt das 24/7-SOC stellt, welche Systeme (Windows, macOS, Linux, Microsoft 365)
  abgedeckt sind, Reaktionsabläufe und Preise pro Gerät. Es sind **keine Preise, Reaktionszeiten oder Zertifikate erfunden**.
- **Rechtstexte** (Impressum, DSGVO, AGB) werden vom Theme nicht verändert. Beim Durchsehen fiel auf: Das Impressum
  verweist auf „deutsches Urheberrecht“ und „§ 5 DDG“ (deutsche Gesetze), die Telefonnummer steht ohne „+“.
  Das sollte jemand mit Rechtskenntnis prüfen – das Theme ändert daran nichts.
- **Bilder**: Das Theme braucht keine Bilder. Wer ein **Beitragsbild** setzt, bekommt es als Hintergrund im Seitenkopf
  mit langsamem Zoom. Logo: Ohne eigenes Logo im Customizer erscheint das ME-IT-Logo als Vektor (passt hell und dunkel).

## Im Editor arbeiten

- **Block-Stile** (Seitenleiste → Stile): Gruppe → *Sektion (weiß/hellgrau/dunkel)*, *Karte*, *Glas-Karte*; Liste → *Häkchen-Liste*;
  Bild → *Zoom beim Scrollen*.
- **Vorlagen** (+ → Vorlagen → ME-IT): Leistungs-Karten, Zoom-Statement, Kennzahlen, Ablauf, FAQ (mit FAQ-Schema), Text + Liste, Kontakt.
- **Symbole auf Karten**: Karte (Gruppe) bekommt unter *Erweitert → Zusätzliche CSS-Klasse* z. B. `meit-icon-shield`.
  Verfügbar: alle Dateinamen aus `meit/assets/icons/` (shield, radar, backup, server, cloud, network, wifi, phone, …).
- **Seitenkopf je Seite**: Feld „ME-IT: Seitenkopf & SEO“ unter dem Editor (Dachzeile, H1, Einleitung, Buttons, Variante
  *Standard / Startseite / Security / Hell / Kein Kopf*).
- **FAQ**: Details-Blöcke in einer Gruppe mit Klasse `meit-faq` – daraus entsteht automatisch das FAQ-Schema für Google.
- **Menü**: Design → Menüs. CSS-Klassen am Menüpunkt: `mega` (Mega-Menü), `icon-radar` (Symbol), `badge-neu`, `menu-cta`
  (Button), `menu-highlight`. Ein benutzerdefinierter Link mit `#` wird zur Spaltenüberschrift.
- **Shortcodes**: `[meit_kontakt]`, `[meit_formular]`, `[meit_telefon]`, `[meit_email]`.

## Aufbau

```
meit/
  style.css, theme.json, functions.php
  header.php, footer.php, page.php, front-page.php, index.php, single.php, 404.php, search.php
  page-templates/   Landingpage (ohne Kopf), Rechtstext
  template-parts/   Seitenköpfe (home, default, security, light), Kontaktband, Beitragsliste
  inc/              options (Customizer), setup, menu (Mega-Menü), template-tags, meta-boxes, seo, shortcodes, blocks, importer
  content/          Seiteninhalte als Blöcke (pages.php, page-edr-mdr-soc.php) + Baukasten (helpers.php)
  assets/css/       content.css (auch im Editor), main.css (Rahmen, Effekte), editor.css
  assets/js/main.js Navigation und Effekte (ohne Abhängigkeiten)
  assets/fonts/     Inter + Space Grotesk (variabel, OFL-Lizenz)
  assets/icons/     SVG-Symbole
  assets/img/       Logo (für Google) und Social-Media-Vorschaubild
```

Anforderungen: WordPress ab 6.5, PHP ab 7.4. Getestet mit WordPress 6.9 und PHP 8.3.
