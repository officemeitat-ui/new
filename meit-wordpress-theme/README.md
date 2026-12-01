# ME-IT WordPress-Theme (www.meit.at)

Eigenes WordPress-Theme mit **Baukasten** für **www.meit.at**. Es ersetzt Colibri WP und den Colibri Page Builder Pro.

Alle bisherigen Seiten sind mit **denselben Adressen (Slugs)** neu aufgebaut. Dazu kommen die neue Angebotsseite
**EDR, MDR & SOC** (`/edr-mdr-soc/`), optimierte Bilder mit Alt-Texten und ein Impressum-Entwurf nach österreichischem Recht.

- **Ordner:** [`meit/`](meit/) – das Theme selbst
- **Zum Hochladen:** `meit.zip` (wird mit `./build-zip.sh` aus dem Ordner erzeugt)

## Was drin ist

| Bereich | Umsetzung |
|---|---|
| Baukasten (wie Elementor/Wix, aber nativ in WordPress) | An jedem Block in der Seitenleiste **„ME-IT: Animation & Sichtbarkeit“**: von unten, Zoom-in, Einblenden, von links/rechts, Zoom beim Scrollen, Parallax, Verzögerung, „nur Desktop“ / „nur Handy“. Karten haben eine **Symbol-Auswahl** mit Vorschau. Eigene Blöcke in der Kategorie **„ME-IT Baukasten“**: Ansprechpartner (Foto + Kontakt), Kontaktkarte, Kontaktformular, Google-Bewertungen, Impressum-Angaben. **14 fertige Vorlagen** (Leistungs-Karten, Zoom-Statement, Kennzahlen, Ablauf, FAQ, Kurz gesagt, Tipp, Referenzen …). **Markenfarben** im Customizer. |
| Neu in 1.2 | **Schwebender Kontakt-Button** (Anrufen, WhatsApp, E-Mail, Anfrage) – ersetzt das Plugin Chaty, lädt nichts von Dritten · **Google-Karte mit 2-Klick-Lösung** (Block „Google-Karte“, lädt erst nach Klick, Entscheidung optional gemerkt) · **Tabs** (Block „Tabs“ mit beliebigem Inhalt pro Reiter, ohne JavaScript alle Inhalte untereinander) · **Kundenstimmen** (Zitat-Block im Stil „Kundenstimme“ + Vorlage) · **Wellen, Schrägen und Bögen** als Übergang zwischen Sektionen (Seitenleiste → „Übergang zur Nachbar-Sektion“, Farbe passt sich automatisch an) |
| Design | Dunkle Seitenköpfe in ME-IT-Türkis, Beitragsbild mit langsamem Zoom, Karten, Mega-Menü, Kontaktband, Fußzeile mit Firmendaten |
| Zoom-Effekte | Hintergrund zoomt beim Scrollen heran; Ken-Burns-Zoom auf Seitenkopf-Bildern; Inhalte blenden gestaffelt mit Zoom ein; großes **Zoom-Statement** (Text zoomt, Kreis öffnet sich); Seitenwechsel mit Zoom; 3D-Neigung; Lichtkegel auf Karten; Zahlen zählen hoch |
| Rücksicht | Alle Effekte aus bei „Bewegung reduzieren“ oder per Schalter im Customizer; ohne JavaScript ist alles sofort sichtbar |
| Texte (SEO + KI-Suche) | Jede Leistungsseite beginnt mit einer **„Kurz gesagt“-Antwort** (wer, was, wo – genau das zitieren Google und KI-Assistenten). Dazu persönliche **„Tipps von Michael“**, Einzugsgebiet mit Orten, ehrliche FAQ. Keine erfundenen Zahlen, Kunden oder Zertifikate. |
| Bilder | 34 Bilder von der bisherigen Website ausgewählt, als **WebP** optimiert (19 MB → 2,1 MB), mit sprechenden Dateinamen und **beschreibenden Alt-Texten**. KI-generierte Bilder sind im Alt-Text als „(Symbolbild)“ gekennzeichnet. Echte Porträtfotos von Michael und die Referenz-Logos (Stangl, Cleanos) sind prominent eingebunden. |
| SEO | Eine H1 je Seite, Brotkrumen, strukturierte Daten: **LocalBusiness**, **Person** (Michael), **Service**, **FAQPage**, **WebPage** mit Aktualisierungsdatum, **BreadcrumbList**. Autorbox „zuletzt aktualisiert“ unter Leistungsseiten. Sprache **de-AT**. Keine doppelten Tags, wenn All in One SEO aktiv ist. |
| KI-Suche (GEO) | **`/llms.txt`** – automatisches Kurzprofil für ChatGPT, Perplexity, Gemini & Co.; klare Fakten (Sitz, Gründung, Einzugsgebiet, Leistungen) überall gleich; Quellenangaben auf der Security-Seite |
| Google | Customizer-Felder für **Google-Unternehmensprofil** und **„Bewertung schreiben“-Link** → Buttons im Kontaktbereich, Link in der Fußzeile, `sameAs` in den strukturierten Daten |
| Rechtliches | Impressum-Entwurf nach § 5 ECG, § 63 GewO und § 25 MedienG; Pflichtangaben kommen aus den Firmendaten. **Kein OS-Plattform-Link mehr** (Plattform seit 20.07.2025 eingestellt). Baustein „Technik dieser Website“ für die Datenschutzerklärung. |
| Tempo | Selbst gehostete Schriften (DSGVO), 2 CSS + 1 JS, kein jQuery, neue JPEG-Uploads erhalten WebP-Unterformate |
| Sicherheit | XML-RPC aus, keine Versionsnummer im Quelltext, keine Benutzernamen über `?author=` oder Sitemap |

**Messwerte lokal** (Lighthouse Mobil, Testserver ohne Kompression/Cache): Performance 94–97, Barrierefreiheit 100,
Best Practices 100, SEO 100, CLS 0. Alle ~1.700 Blöcke der Seiten öffnen im Editor ohne Fehler.

## Installation (zuerst auf Staging!)

1. **Sicherung** (Dateien + Datenbank), am besten zuerst auf einer Staging-Kopie testen.
2. **Design → Themes → Theme hochladen** → `meit.zip` → Installieren → **Aktivieren**.
3. **Design → Customizer → ME-IT Firmendaten** prüfen und ergänzen. Besonders wichtig:
   - **Gewerbe laut Gewerbeschein**. Das Feld ist absichtlich leer, bis es ausgefüllt ist; das Impressum zeigt so lange „bitte ergänzen“.
   - Gewerbebehörde (Vorschlag: Bezirkshauptmannschaft Hallein), Kammer, Unternehmensgegenstand
   - **Google-Unternehmensprofil** und **Bewertungslink** (Unternehmensprofil → „Rezensionen erhalten“), LinkedIn
4. **Design → ME-IT Inhalte**:
   - Seiten anhaken.
   - **„Vorhandene Seiten überschreiben“** anhaken (der alte Stand bleibt als Revision erhalten).
   - Bilder übernehmen, Menüs anlegen.
   - Optional **„Impressum durch den neuen Entwurf ersetzen“** anhaken.
   - Auf **Inhalte einrichten** klicken.
5. **All in One SEO**: Titel und Beschreibungen der bestehenden Seiten bleiben erhalten. Für `/edr-mdr-soc/` eintragen (Vorschläge
   stehen im Feld „ME-IT: Seitenkopf & SEO“). Den Abschnitt „Technik dieser Website“ (Vorlage) in die Datenschutzerklärung übernehmen.
6. **Colibri Page Builder Pro**, **Colibri WP** und **Chaty** deaktivieren (der Kontakt-Button ist jetzt im Theme;
   WhatsApp-Nummer im Customizer unter „ME-IT Firmendaten“ eintragen, Schalter unter „ME-IT SEO & Effekte“).

Per WP-CLI: `wp meit import --overwrite [--impressum] [--pages=edr-mdr-soc,contact] [--skip-menus] [--skip-media]`

## Vor dem Livegang bitte prüfen

- **EDR/MDR/SOC**: Der Text ist herstellerneutral. Bitte ergänzen bzw. bestätigen:
  - welcher Partner das 24/7-SOC stellt
  - welche Systeme abgedeckt sind
  - die Preise pro Gerät

  Es sind keine Preise, Reaktionszeiten oder Zertifikate erfunden.
- **Zahlen und Quellen** auf der Security-Seite (Stand Dezember 2026): BK Cybercrime Report 2025, KPMG/KSÖ 2026, Datenschutzbehörde,
  Verizon DBIR 2026, IBM 2026, Sophos 2026, NIS2/NISG 2026, DSGVO.
  - Die Seiten des Bundeskriminalamts und von KPMG ließen sich in der Recherche nicht direkt öffnen. Ihre Zahlen stammen aus Auszügen der dort verlinkten Originale.
  - Bitte in den PDFs stichprobenartig gegenprüfen.
- **Impressum-Entwurf**: Er ist **keine Rechtsberatung**.
  - Zu prüfen: Gewerbewortlaut, Behörde und ob eine Schlichtungsstelle angegeben werden muss. Das ist nur nötig, wenn ihr euch einer angeschlossen habt (§ 19 AStG).
  - Das alte Impressum verwies auf deutsche Gesetze („§ 5 DDG“, „deutsches Urheberrecht“) und nannte die Kammer als Aufsichtsbehörde. Das ist im Entwurf korrigiert.
- **AGB**: Eine eventuelle Verlinkung der OS-Plattform entfernen, denn die Plattform gibt es seit 20.07.2025 nicht mehr.

## Platz 1 in Salzburg – was die Website kann und was zusätzlich zählt

Die Website ist technisch und inhaltlich auf Auffindbarkeit gebaut. Eine Platzierung garantieren kann niemand. Für lokale
Suchen („IT-Betreuung Hallein“, „IT-Dienstleister Salzburg“) und KI-Antworten zählen außerdem:

1. **Google-Unternehmensprofil** vollständig pflegen:
   - Kategorien „IT-Dienstleister“ und „Computer-Reparaturservice“
   - Leistungen, Öffnungszeiten und echte Fotos
   - regelmäßig Beiträge veröffentlichen
2. **Echte Google-Bewertungen** aktiv einholen: nach jedem erledigten Auftrag den Bewertungslink schicken und jede Bewertung beantworten.
3. **Gleiche Firmendaten überall** (Name, Adresse, Telefon), z. B. bei WKO Firmen A-Z, Herold, Bing Places, Apple Business Connect und LinkedIn.
4. **Erwähnungen und Links aus der Region**: Referenzkunden, Vereine, Gemeinde, Kooperationspartner (Praxissoftware-Hersteller, Securepoint-Partnerliste).
5. **Search Console und Bing Webmaster Tools** einrichten (z. B. über AIOSEO) und die Sitemap einreichen.
6. **Cloudflare**: Unter „AI Crawl Control“ bzw. „Block AI bots“ prüfen, dass KI-Crawler (GPTBot, ClaudeBot, PerplexityBot …) **nicht blockiert** sind. Cloudflare blockiert sie bei neuen Domains standardmäßig, und dann kann die Seite in KI-Antworten nicht auftauchen.
7. **Regelmäßig Neues**: z. B. ein kurzer Beitrag pro Monat zu echten Fragen aus dem Alltag („Phishing-Mail erhalten – was tun?“), geschrieben von Michael.

## Im Editor arbeiten

- **Baukasten-Panel**: Block auswählen → Seitenleiste → „ME-IT: Animation & Sichtbarkeit“. Gestrichelter Rahmen im Editor:
  türkis = Animation gesetzt, orange = nur auf einem Gerätetyp sichtbar.
- **Symbole**: Karte auswählen → „ME-IT: Symbol der Karte“.
- **Eigene Blöcke**: + → „ME-IT Baukasten“ (Ansprechpartner, Kontaktkarte, Formular, Google-Bewertungen, Google-Karte, Tabs,
  Impressum-Angaben). **Vorlagen**: + → Vorlagen → ME-IT (18 Stück, u. a. Tabs, Kundenstimmen, Karte, Sektion mit Welle).
- **Form-Übergänge**: Sektion (Gruppe) auswählen → „ME-IT: Animation & Sichtbarkeit“ → „Übergang zur Nachbar-Sektion“.
- **Kundenstimmen**: nur echte Zitate mit Einverständnis der Kunden verwenden (Vorlage „Kundenstimmen“).
- **Block-Stile**:
  - Gruppe: Sektion (weiß/hellgrau/dunkel), Karte, Glas-Karte
  - Liste: Häkchen-Liste
  - Bild: Zoom beim Scrollen
- **Seitenkopf je Seite**: Feld „ME-IT: Seitenkopf & SEO“ unter dem Editor. Das **Beitragsbild** wird zum Hintergrund im Seitenkopf.
- **FAQ**: Details-Blöcke in einer Gruppe mit Klasse `meit-faq`. Daraus entsteht automatisch das FAQ-Schema.
- **Menü**: Design → Menüs. Klassen am Menüpunkt:
  - `mega`: Mega-Menü
  - `icon-radar`: Symbol
  - `badge-neu`: „Neu“-Etikett
  - `menu-cta`: Menüpunkt als Button
  - `menu-highlight`: hervorgehobener Menüpunkt

## Aufbau

```
meit/
  style.css, theme.json, functions.php, header.php, footer.php, page.php, …
  page-templates/   Landingpage (ohne Kopf), Rechtstext
  template-parts/   Seitenköpfe, Kontaktband, Autorbox, Beitragsliste
  inc/              options (Customizer), setup, menu, template-tags, meta-boxes, seo (+ llms.txt),
                    shortcodes, blocks (Stile/Vorlagen), builder (Baukasten), media, importer
  content/          Seiteninhalte als Blöcke: pages.php, page-*.php, extras.php (Kurz gesagt/Tipps/Bilder),
                    legal.php (Impressum-Entwurf, Datenschutz-Baustein), helpers.php, media/ (WebP + media.json)
  assets/           css (content, main, editor), js (main, editor), fonts, icons, img
```

Anforderungen: WordPress ab 6.5, PHP ab 7.4. Getestet mit WordPress 6.9 und PHP 8.3.
