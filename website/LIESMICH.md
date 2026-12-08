# Website www.cleanos.at

Neue, statische Website der Cleanos GmbH: ersetzt die bisherige WordPress-Seite (Colibri-Pagebuilder,
jQuery, 25 Skripte, Bilder mit bis zu 8 MB). Gleiche Inhalte und Adressen, neu geordnet, dazu
Karriere-Seite mit Bewerbungsformular, Impressum und eine kurze Datenschutzerklärung.

**Aussehen wie bisher:** das ganze Logo (Dach, Tropfen, Schriftzug, „Gebäudereinigung | Facility Service“)
oben rechts auf der weißen Schräge, darunter „Kontaktieren Sie uns!“ und der grüne Menü-Knopf; oben auf
jeder Seite ein großes Foto mit blauem Band und heller, gesperrter Überschrift; grüne Knöpfe, Salbeigrün,
grüne Überschriften, die Siegel „Meisterbetrieb“ und „Gebäudereiniger & Hausbetreuer“; am Ende jeder Seite
das Rasenfoto mit „Wir freuen uns, von Ihnen zu hören!“, gelben Linien, Adresse, Telefon und E-Mail.
Schrift Open Sans wie bisher. Bewusst anders: dunkle statt weißer Schrift auf den grünen Knöpfen und ein
etwas kräftigeres Blau im Band (sonst zu wenig Kontrast zum Lesen), dazu eine Fußzeile mit allen Seiten.

## Was schneller ist

Gemessen am 8.12.2026, Startseite, Handy mit gedrosseltem Netz (Lighthouse 12, „Slow 4G“):

| | bisher (WordPress) | neu |
|---|---|---|
| Datenmenge Startseite | 10,6 MB | 0,2 MB |
| Anfragen | 46 (25 Skripte, 4 Stylesheets) | 10 (1 Seite, 1 Schrift, 7 Bilder, Symbol) |
| Lighthouse Leistung | 80 | 100 |
| Lighthouse Barrierefreiheit / Best Practices / SEO | 100 / 96 / 100 | 100 / 100 / 100 |
| Kontaktseite: größtes Element sichtbar (eigene Messung, Slow 4G) | 23,8 s | 0,7 s |

Die neuen Werte stammen aus der Vorschau auf dem eigenen Rechner. Am Webspace kommt die Antwortzeit des
Servers dazu; die ist bei fertigen HTML-Dateien deutlich kürzer als bei WordPress (bisher 0,4–0,9 s je Seite).

Warum: Jede Seite ist eine fertige HTML-Datei (kein PHP, keine Datenbank). Das CSS steckt in der Seite
(keine zusätzliche Anfrage), es gibt kein JavaScript und nichts von fremden Servern. Die Schrift Open Sans
(eine Datei, 47 KB, alle Stärken) kommt vom eigenen Webspace statt von Google; bis sie da ist, steht der
Text in einer gleich großen Ersatzschrift, nichts springt. Fotos kommen als AVIF bzw. WebP in passender
Größe, unter dem sichtbaren Bereich erst beim Scrollen. Bilder und Schrift haben einen Hash im Namen und
dürfen ein Jahr im Browser bleiben.

Nebenbei: keine Cookies, kein Tracking, deshalb kein Cookie-Banner. Google Analytics (bisher über
Site Kit) fällt weg. Wer Besucherzahlen braucht: die Statistik im Kundenbereich des Webspace oder die
Google Search Console (Bestätigung per DNS, ohne Skript auf der Seite).

## Aufbau

| Pfad | Inhalt |
|---|---|
| `firma.json` | Firmendaten (Adresse, Telefon, UID, Team, Formular-Empfänger, Stellen, Weiterleitungen) |
| `leistungen.json` | die sechs Leistungen: Karten auf Start- und Leistungsseite, Menü, Fußzeile, Formular |
| `seiten/` | die Seiten; Dateiname = Adresse (`leistungen/winterdienst.html` → `/leistungen/winterdienst/`) |
| `vorlage/seite.html` | Rahmen jeder Seite: Kopf, Menü, Fußzeile |
| `vorlage/teile/` | wiederkehrende Abschnitte (Aufruf, Ablauf, „Warum Cleanos“, Formulare) |
| `vorlage/stil.css` | Gestaltung wie die bisherige Seite (Farben, Schräge, Band, Knöpfe) |
| `vorlage/symbole.js` | Symbole als SVG |
| `bilder/` | fertige Bilder (AVIF, WebP, Logo als PNG) und `bilder.json`; erzeugt mit `werkzeug/bilder.py` |
| `schrift/` | Open Sans (woff2, freie Lizenz SIL OFL, `OFL.txt`) |
| `php/anfrage.php` | Formular: schickt die Anfrage bzw. Bewerbung als E-Mail |

`scripts/website.js` baut alles nach `dist-website/`, `scripts/website-hochladen.js` lädt es hoch,
`test/website.test.js` prüft Seiten, Links, Sicherheitsregeln und das Formular.

## Ändern

- **Texte:** in `seiten/…html`. Jede Datei beginnt mit `<!--seite { "titel", "beschreibung", … } -->`
  (Titel und Beschreibung für Google). Platzhalter: `{{firma.telefon}}`, `{{symbol:telefon}}`,
  `{{> aufruf}}` (Teil), `{{baustein:team}}` (aus `firma.json` erzeugt), Bilder mit
  `<bild name="team" alt="…" groessen="(min-width: 860px) 45vw, 100vw">`.
- **Foto oben auf einer Seite:** im Kopf der Seite `"held": "held-team"` (Name aus `bilder/bilder.json`,
  ohne Angabe das Wasserfoto `held-wasser`). Der Knopf im blauen Band: `"heldKnopf": ["Text", "/adresse/"]`
  oder `false` für keinen.
- **Firmendaten, Team, Empfänger der Formulare:** `firma.json`. Werte in `⟨…⟩` sind noch offen.
- **Stellenanzeige:** in `firma.json` unter `stellen` eintragen (Vorlage `_stellen_beispiel`). Der Bau
  verlangt das Feld `gehalt`: In Österreich muss ein Inserat das KV-Mindestentgelt und die Bereitschaft
  zur Überzahlung nennen (§ 9 Abs. 2 GlBG). Ohne Eintrag zeigt die Karriere-Seite die Initiativbewerbung.
- **Neues Bild:** Original irgendwo ablegen, in `werkzeug/bilder.py` unter `BILDER` eintragen und
  `python3 website/werkzeug/bilder.py <Ordner der Originale>` laufen lassen (braucht Pillow).
- **Neue Seite:** Datei in `seiten/` anlegen; sie kommt von selbst in die Sitemap.
- **Alte Adresse weiterleiten:** in `firma.json` unter `weiterleitungen`.

```bash
npm run website            # bauen; offene Angaben ⟨…⟩ werden aufgelistet
npm run website:vorschau   # bauen und unter http://localhost:8090 ansehen (Formular schickt dort nichts)
node --test test/website.test.js
```

## Vor dem Start erledigen

1. **Firmenbuchnummer** in `firma.json` → `recht.firmenbuchnummer` eintragen (steht im Impressum,
   Pflichtangabe). Solange sie fehlt, wird nicht hochgeladen.
2. **Impressum prüfen:** Firmenbuchgericht (Landesgericht Salzburg), Gewerbe, Kammer (WKO Salzburg,
   Landesinnung) und Gewerbebehörde (BH Hallein) sind aus dem Standort abgeleitet, nicht von der alten
   Seite übernommen (die hatte kein Impressum).
3. **Aussagen bestätigen,** die aus der Cleanos App stammen und nicht auf der alten Seite standen:
   automatischer Schnee- und Glätte-Alarm im Winterdienst, Objektkontrollen mit Prüfprotokoll,
   Mülltonnen nach Abfuhrkalender, Dienstplan per E-Mail oder WhatsApp (Karriere).
4. **Bilder:** übernommen von der alten Seite (iStock, Canva, Teamfotos, die beiden Siegel). Kurz prüfen,
   ob die Lizenzen auf Cleanos laufen (dann dürfen sie auf der eigenen neuen Seite weiter verwendet werden),
   ob das Siegel „Gebäudereiniger & Hausbetreuer“ weiter geführt werden darf, und ob Carina
   Auer-Janschitz ein Foto möchte (derzeit Initialen). Eigene Fotos von Team und Objekten wirken stärker
   als Stockfotos; für den Winterdienst gibt es noch keines (derzeit ein Symbol).
5. **Absender der Formular-Mails** (`formular.absender`) muss ein Postfach von cleanos.at sein.

## Live schalten (World4You)

Empfohlen ist ein eigener Ordner statt des WordPress-Ordners: Die Umstellung dauert Sekunden, und der
Rückweg zu WordPress ist ein Klick.

1. Im Webspace einen Ordner anlegen, z. B. `/website`.
2. `hochladen-website.json` im Projektordner anlegen (kommt nicht ins Repository):
   `{ "ordner": "/website" }` – Server, Benutzer und FTPS kommen aus `hochladen.json` der App,
   oder vollständig: `{ "host": "…", "benutzer": "…", "ordner": "/website", "sicher": true }`.
3. `npm run website:hochladen` (baut streng, fragt nach dem FTP-Passwort). Das Skript lädt nie in den
   Ordner der App und nur mit `--neben-wordpress` in einen Ordner mit WordPress.
4. Zum Testen eine Subdomain (z. B. `neu.cleanos.at`) im Kundenbereich auf `/website` zeigen lassen:
   Seiten durchklicken, **beide Formulare absenden und prüfen, ob die E-Mails ankommen.**
5. Im Kundenbereich bei `www.cleanos.at` und `cleanos.at` das Verzeichnis auf `/website` umstellen.
   Danach prüfen: `http://cleanos.at` landet auf `https://www.cleanos.at/`, `/team/` auf
   `/unternehmen/#team`, `/unterhaltsreinigung1/` auf `/leistungen/unterhaltsreinigung/`.
6. In der Google Search Console die neue Sitemap `https://www.cleanos.at/sitemap.xml` einreichen.
7. WordPress ein paar Wochen als Rückweg behalten, dann sichern und löschen: Ein liegengelassenes
   WordPress mit alten Plugins ist ein Einfallstor, auch wenn die Domain nicht mehr darauf zeigt.

Wichtig: Die `.htaccess` der Website gilt in Apache auch für Unterordner. Liegt sie im Hauptordner und die
App darunter (z. B. `/app`), betrifft sie auch die App. Sie ist dafür ausgelegt (keine Regeln, die der App
schaden, Weiterleitungen nur für `cleanos.at`), sauberer ist trotzdem der eigene Ordner.

## Technik

- **Sicherheit** (`.htaccess`): Content-Security-Policy ohne Skripte, nur das eingebettete Stylesheet
  (per Hash), eigene Bilder und die eigene Schrift; HTTPS erzwungen (mit HSTS), `cleanos.at` → `www.cleanos.at`,
  nosniff, Referrer- und Permissions-Policy. Alte WordPress-Pfade (`/wp-admin`, `/wp-login.php`,
  `/xmlrpc.php` …) antworten mit „410 Gone“.
- **Formular** (`anfrage.php`, PHP ab 7.4): schickt eine Text-Mail an die Empfänger aus `firma.json`,
  „Antworten“ geht an die anfragende Person. Gegen Spam: unsichtbares Feld, höchstens 5 Anfragen
  je Stunde und Adresse (nur ein Hash der IP-Adresse, nach einem Tag gelöscht), höchstens 3 Links,
  nur von der eigenen Seite. Gespeichert wird nichts. Funktioniert ohne JavaScript.
- **Suchmaschinen:** Titel und Beschreibung je Seite, `canonical`, `sitemap.xml`, `robots.txt`,
  strukturierte Daten (LocalBusiness mit Adresse, Telefon, UID, Leistungen; Brotkrumen),
  Vorschaubild für WhatsApp und soziale Netzwerke, 301-Weiterleitungen aller alten Adressen.
- **Barrierefreiheit:** echte Überschriften-Reihenfolge, „Zum Inhalt springen“, sichtbarer Fokus,
  Formularfelder mit Beschriftung, Kontrast mindestens 4,5:1 (große Überschriften 3:1), Menü ohne JavaScript (`<details>`,
  ein Tipp neben die Menüleiste schließt sie), „Bewegung reduzieren“ wird beachtet.
