# Website www.cleanos.at

Neue, statische Website der Cleanos GmbH: ersetzt die bisherige WordPress-Seite (Colibri-Pagebuilder,
jQuery, 25 Skripte, Bilder mit bis zu 8 MB). Gleiche Inhalte und Adressen, neu geordnet, dazu
Karriere-Seite mit Bewerbungsformular, Impressum und eine kurze Datenschutzerklärung.

**Aussehen wie bisher:** das ganze Logo (Dach, Tropfen, Schriftzug, „Gebäudereinigung | Facility Service“)
oben rechts auf der weißen Schräge, darunter „Kontaktieren Sie uns!“ und der grüne Menü-Knopf (im Menü klappen
„Leistungen“ und „Einsatzgebiet“ auf, die Gruppe der aktuellen Seite ist offen); oben auf jeder Seite ein großes Foto mit blauem Band und heller, gesperrter Überschrift; grüne Knöpfe, Salbeigrün,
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
(keine zusätzliche Anfrage), und zwar nur der Teil, den die Seite braucht (16 bis 22 KB statt 27 KB für alles).
Es gibt kein JavaScript und nichts von fremden Servern. Die Schrift Open Sans
(eine Datei, 37 KB, Stärken 300 bis 700, auf die verwendeten Zeichen gekürzt) kommt vom eigenen Webspace statt von Google; bis sie da ist, steht der
Text in einer gleich großen Ersatzschrift, nichts springt. Fotos kommen als AVIF bzw. WebP in passender
Größe, unter dem sichtbaren Bereich erst beim Scrollen. Bilder und Schrift haben einen Hash im Namen und
dürfen ein Jahr im Browser bleiben. Zeigt man auf einen Link zu einer eigenen Seite (am Handy: Finger drauf),
lädt der Browser sie schon im Hintergrund fertig; der Klick öffnet sie dann ohne Wartezeit (Speculation Rules
in Chrome und Edge, ohne JavaScript; andere Browser laden ganz normal).

Nebenbei: keine Cookies, kein Tracking, deshalb kein Cookie-Banner. Google Analytics (bisher über
Site Kit) fällt weg. Wer Besucherzahlen braucht: die Statistik im Kundenbereich des Webspace oder die
Google Search Console (Bestätigung per DNS, ohne Skript auf der Seite).

## Aufbau

| Pfad | Inhalt |
|---|---|
| `firma.json` | Firmendaten (Adresse, Telefon, UID, Team, Einsatzgebiet, Formular-Empfänger, Stellen, Weiterleitungen) |
| `leistungen.json` | die sechs Leistungen: Karten auf Start- und Leistungsseite, Menü, Fußzeile, Formular |
| `seiten/` | die Seiten; Dateiname = Adresse (`leistungen/winterdienst.html` → `/leistungen/winterdienst/`) |
| `vorlage/seite.html` | Rahmen jeder Seite: Kopf, Menü, Fußzeile |
| `vorlage/teile/` | wiederkehrende Abschnitte (Aufruf, Ablauf, „Warum Cleanos“, Formulare) |
| `vorlage/stil.css` | Gestaltung wie die bisherige Seite (Farben, Schräge, Band, Knöpfe). Blöcke `/* nur mit: .klasse */ … /* ende */` kommen nur in Seiten, die eine der Klassen verwenden; der Bau prüft, dass jede Regel darin dazupasst |
| `vorlage/symbole.js` | Symbole als SVG |
| `bilder/` | fertige Bilder (AVIF, WebP, Logo als PNG) und `bilder.json`; erzeugt mit `werkzeug/bilder.py` |
| `schrift/` | Open Sans (woff2, freie Lizenz SIL OFL, `OFL.txt`) |
| `php/anfrage.php` | Formular: schickt die Anfrage bzw. Bewerbung als E-Mail |
| `druck/` | Bewertungskarte (A4 mit vier Karten A6) und QR-Code für www.cleanos.at/bewertung |
| `google-profil.md` | Texte zum Einfügen ins Google-Unternehmensprofil, Vorlagen für Bewertungen |

`scripts/website.js` baut alles nach `dist-website/`, `scripts/website-hochladen.js` lädt es hoch,
`scripts/website-bewertung.js` erzeugt Bewertungskarte und QR-Code,
`test/website.test.js` prüft Seiten, Links, Sicherheitsregeln, das Formular und den QR-Code.

## Ändern

- **Texte:** in `seiten/…html`. Jede Datei beginnt mit `<!--seite { "titel", "beschreibung", … } -->`
  (Titel und Beschreibung für Google). Platzhalter: `{{firma.telefon}}`, `{{symbol:telefon}}`,
  `{{> aufruf}}` (Teil), `{{baustein:team}}` (aus `firma.json` erzeugt), Bilder mit
  `<bild name="team" alt="…" groessen="(min-width: 860px) 45vw, 100vw">`.
- **Schreibweise:** Texte ganz normal schreiben (Gedankenstrich „–“, Anführungszeichen „…“). Beim Bau
  kommen automatisch geschützte Leerzeichen dazu, damit nichts unschön umbricht: vor dem Gedankenstrich,
  in der Telefonnummer, bei „z. B.“, „§ 14“, „Art. 6 Abs. 1“, „St. Koloman“, „350 m²“, „5400 Hallein“,
  „1. März“, „von 6 bis 22 Uhr“, „§ 21 Abs. 1 Z 8 MRG“ und „Cleanos GmbH“; aus „geht's“ wird „geht’s“.
  Nach einem Ergänzungsstrich („Glas- und Fassadenreinigung“) endet keine Zeile. **Wörter werden nie getrennt** (am Handy und
  am PC): keine Silbentrennung, und Wörter mit Binde-, Gedanken- oder Schrägstrich („HACCP-Standard“,
  „24/7-Notrufnummer“, „6–22 Uhr“) kommen automatisch in `<span class="zus">…</span>`. Ein Ausdruck aus
  mehreren Wörtern, der nie umbrechen soll, kommt ebenfalls in `<span class="zus">…</span>`. Kein `&shy;`
  verwenden. Ein neues sehr langes Wort in einer großen Überschrift auf dem Handy (320 px) ansehen.
- **Foto oben auf einer Seite:** im Kopf der Seite `"held": "held-team"` (Name aus `bilder/bilder.json`,
  ohne Angabe das Wasserfoto `held-wasser`). Der Knopf im blauen Band: `"heldKnopf": ["Text", "/adresse/"]`
  oder `false` für keinen. Am Handy und am Tablet hochkant ist nur ein schmaler Streifen des Fotos zu
  sehen. Handys im Hochformat bekommen deshalb nur einen quadratischen Ausschnitt des Fotos (etwa halb so
  groß wie das ganze, `<name>-hoch-<breite>`), mit genau demselben sichtbaren Teil. Wo das Motiv nicht in der
  Mitte liegt, steht der Ausschnitt in `website/werkzeug/bilder.py` unter `HOCHKANT_FOKUS` (Prozent von
  links, z. B. `'held-kontakt': 85`; dazu die Klasse `.fokus-85` in `stil.css`). Nach einer Änderung
  `bilder.hochkant('<Ordner mit den Originalen>')` laufen lassen (Aufruf steht im Skript). Neues Foto oben:
  am Handy (390 px) ansehen, ob Gesicht oder Motiv im Bild bleiben.
- **Brotkrumen (Start › Ratgeber › …):** zeigen den `"titel"`. Ist er lang, kürzt `"pfadTitel"` nur die
  Brotkrumen (der Titel im Browser bleibt).
- **Kurze Seiten mit mittigem Text** (Danke, Bewertung): `<div class="huelle text mitte">`. Auf Seiten mit
  breiten und schmalen Abschnitten (Orte, Unternehmen) steht der schmale Text mit `buendig` an derselben
  Kante wie die übrigen Abschnitte.
- **Firmendaten, Team, Empfänger der Formulare:** `firma.json`. Werte in `⟨…⟩` sind noch offen.
- **Stellenanzeige:** in `firma.json` unter `stellen` eintragen (Vorlage `_stellen_beispiel`). Der Bau
  verlangt das Feld `gehalt`: In Österreich muss ein Inserat das KV-Mindestentgelt und die Bereitschaft
  zur Überzahlung nennen (§ 9 Abs. 2 GlBG). Ohne Eintrag zeigt die Karriere-Seite die Initiativbewerbung.
- **Neues Bild:** Original irgendwo ablegen, in `werkzeug/bilder.py` unter `BILDER` eintragen und
  `python3 website/werkzeug/bilder.py <Ordner der Originale>` laufen lassen (braucht Pillow). Ein neues
  Foto oben (`held-…`) bekommt dabei auch sein Vorschaubild zum Teilen (`teilen-….jpg`). Nur einzelne
  Bilder neu erzeugen: die Namen anhängen, z. B. `… <Ordner> held-winter winterdienst`.
  Danach in `bildtexte.json` Alt-Text und Dateinamen eintragen (Pflicht, sonst bricht der Bau ab):
  `"alt"` beschreibt in einem Satz, was zu sehen ist (keine Stockfotos als „unser Team“ ausgeben),
  `"datei"` ist der Name, unter dem Google das Bild findet, klein und mit Bindestrichen, z. B.
  `winterdienst-traktor-schneepflug` → `bilder/winterdienst-traktor-schneepflug-1280.<hash>.avif`.
  Ein `alt` direkt am `<bild …>`-Tag geht vor; `alt=""` heißt reiner Schmuck (nur das Rasenbild im Fuß).
- **Symbol (Favicon):** das Logo unverändert, wie im App-Symbol (`assets/cleanos-app-192.png`);
  `werkzeug/bilder.py` schreibt daraus `favicon.ico` (16, 32, 48 px), `icon-192.png` und
  `apple-touch-icon.png`. Das Logo selbst wird für die Website nicht verändert.
- **Vorschau beim Teilen:** `og:image` ist das Foto oben auf der Seite als 1200 × 630, `og:image:alt`
  und `twitter:image:alt` kommen aus `bildtexte.json`. Strukturierte Daten nennen dasselbe Foto in voller
  Größe (Leistung: `Service.image`, Ratgeber: `Article.image`, Startseite: `LocalBusiness.image`).
- **Eigene Grafiken (Ratgeber):** `scripts/website-grafiken.js` zeichnet sie beim Bau als SVG aus den
  Zahlen im Code (ÖNORM-D-2050-Höchstwerte, Räumpflicht-Skizze, Reinigungsarten, Rechenbeispiel,
  Ampel Hausbetreuung oder Gebäudereiniger nach der Ampelkarte der Wirtschaftskammer, „Wer zahlt die
  Hausbetreuung?“ nach MRG und WEG). Im
  Artikel steht `<grafik name="…">` (mit `tabelle` zusätzlich die Zahlen als aufklappbare Tabelle). Daraus
  wird ein `<figure>` mit Handy-Fassung (360 px) und PC-Fassung (720 px), Alt-Text, Bildunterschrift und
  Quelle; die Grafik kommt in die Sitemap und als `ImageObject` (Urheber Cleanos) in die Artikeldaten.
  Nur Zahlen und Aussagen verwenden, die im Artikel mit Quelle stehen. Neue Grafik: Funktion und Eintrag
  in `GRAFIKEN` anlegen, ansehen (Handy und PC), der Test prüft, dass keine Beschriftung hinausragt.
  Ampelfarben (erlaubt, eingeschränkt, nicht erlaubt) immer mit Zeichen und Wort, nie die Farbe allein.
- **Sitemap:** jede öffentliche Seite mit ihren Fotos (für Google Bilder) und dem Datum der letzten
  Änderung: bei Ratgebern `geaendert`/`veroeffentlicht`, sonst der letzte Git-Commit der Seitendatei.
- **Neue Seite:** Datei in `seiten/` anlegen; sie kommt von selbst in die Sitemap.
- **Ratgeber-Artikel:** Datei in `seiten/ratgeber/` anlegen (Vorlage: `raeum-und-streupflicht.html`). Im Kopf
  `"artikel": { "nr", "veroeffentlicht": "JJJJ-MM-TT", "symbol", "ueberschrift", "kurz" }`; bei einer
  Überarbeitung `"geaendert"` ergänzen. Der Artikel erscheint dann von selbst auf `/ratgeber/`, auf der
  Startseite, in `llms.txt` und in der Artikelliste (`ItemList`) der Übersicht. Nur schreiben, was stimmt: Gesetze mit Paragraf und Link zum RIS, Aussagen
  über Cleanos nur, wenn sie bestätigt sind.
- **Einsatzgebiet:** `firma.json` → `einsatzorte` (Orte für Seiten und Google-Daten) und `regionen`
  (die Ortsseiten mit Kurztext für Startseite, Menü und Fußzeile). Neue Ortsseite, z. B. für Hallwang:
  `seiten/gebaeudereinigung-hallwang.html` anlegen (Vorlage: die Salzburg-Seite) und unter `regionen` eintragen.
- **Alte Adresse weiterleiten:** in `firma.json` unter `weiterleitungen`.
- **Bewertungen:** Bewertet wird nur auf Google, es gibt keine eigene Bewertung. www.cleanos.at/bewertung
  (diese Adresse steht im QR-Code) leitet sofort zu Google weiter: ohne eingetragenen Link zum Eintrag in
  Google Maps (dort unter „Rezensionen“), mit dem Link „Rezensionen anfordern“ aus dem Google-Profil in
  `firma.json` → `bewertung` direkt ins Bewertungsfenster. Gedruckte Karten bleiben gültig, auch wenn sich
  der Google-Link ändert. Karte und QR-Code neu erzeugen (z. B. nach neuer Telefonnummer):
  `npm run website:bewertungskarte`.

```bash
npm run website            # bauen; offene Angaben ⟨…⟩ werden aufgelistet
npm run website:vorschau   # bauen und unter http://localhost:8090 ansehen (Formular schickt dort nichts)
npm run website:bewertungskarte   # Bewertungskarte (PDF) und QR-Code nach website/druck/
node --test test/website.test.js
```

## Vor dem Start erledigen

1. **Impressum prüfen:** Firmenbuchnummer (FN 637211a) und Firmenbuchgericht (Landesgericht Salzburg)
   stimmen mit dem Firmenbuch überein (EVI, Dezember 2026). Gewerbe, Kammer (WKO Salzburg, Landesinnung)
   und Gewerbebehörde (BH Hallein) sind aus dem Standort abgeleitet, nicht von der alten Seite übernommen
   (die hatte kein Impressum).
2. **Bilder:** übernommen von der alten Seite. KI-Bilder (z. B. die Fußmatten), Canva-Designs
   („Design ohne Titel …“) und eigene Fotos (Team) sind in Ordnung. Zwei Fotos stammen laut Dateiname von
   **iStock** (Getty Images): `iStock-1191081847` (Foto oben bei der Unterhaltsreinigung) und
   `iStock-1264145990` (Rasen im Aufruf unten auf jeder Seite und Grünflächen bei der Hausbetreuung).
   iStock-Fotos brauchen eine gekaufte Lizenz; Getty verschickt bei fehlender Lizenz Rechnungen. Lizenz
   im iStock-Konto (oder beim früheren Webdesigner) nachsehen oder die zwei Fotos ersetzen. Außerdem: Darf
   das Siegel „Gebäudereiniger & Hausbetreuer“ weiter geführt werden, möchte Carina Auer-Janschitz ein Foto
   (derzeit Initialen)? Eigene Fotos von Team und Objekten wirken stärker als Stockfotos.
   Winterdienst: Das Bild oben (`held-winter`, blauer Traktor mit Cleanos-grünem Schneepflug vorne auf
   einer verschneiten Waldstraße) ist **mit KI erzeugt** (RealVisXL V5.0 auf Basis von Stable Diffusion XL, Lizenz
   CreativeML Open RAIL++-M: gewerbliche Nutzung erlaubt, keine Namensnennung nötig), daher steht kein
   Fotonachweis am Bild. Der Mann mit Schneefräse (`winterdienst`, Karte und Abschnitt) ist frei von
   **Pexels** (Foto 4325328 von Александр Коновалов; Pexels-Lizenz: gewerbliche Nutzung erlaubt,
   Namensnennung nicht nötig; nicht erlaubt ist, den Eindruck zu erwecken, die abgebildete Person empfehle
   Cleanos). Fotos mit Creative-Commons-Lizenz (z. B. von Wikimedia Commons) bitte nicht verwenden: Sie
   verlangen einen sichtbaren Nachweis mit Autor und Lizenz. Ein eigenes Foto vom Cleanos-Räumfahrzeug mit
   Mitarbeiter in Firmenkleidung wäre am besten: unter demselben Namen in `bilder.py` eintragen.
3. **Absender der Formular-Mails** (`formular.absender`) muss ein Postfach von cleanos.at sein.

Bestätigt von Cleanos (Dezember 2026): Übernahme der Räum- und Streupflicht per Vertrag, automatischer
Schnee- und Glätte-Alarm, Objektkontrollen mit Prüfprotokoll, Mülltonnen nach Abfuhrkalender, Dienstplan
per E-Mail oder WhatsApp.

## Bei Google gefunden werden: Salzburg, Hallein, Tennengau

Ziel: bei Suchen wie „Gebäudereinigung Salzburg“, „Reinigungsfirma Hallein“ oder „Stiegenhausreinigung
Tennengau“ und in Google Maps weit oben stehen. Die Website liefert dafür die Grundlage. Den ersten Platz
kann aber niemand versprechen: Bei Suchen mit Ort zählen das Google-Unternehmensprofil, die Bewertungen und
die Entfernung zum Suchenden mindestens so viel wie die Website. Google braucht nach dem Umstieg einige
Wochen, bis es die neuen Seiten aufgenommen hat; bessere Plätze zeigen sich meist nach Wochen bis Monaten.

**Auf der Website (erledigt):**

- **Titel und Beschreibungen nennen Leistung und Ort**, z. B. „Gebäudereinigung Salzburg, Hallein &
  Tennengau | Cleanos GmbH“ (Startseite) oder „Hausbetreuung & Stiegenhausreinigung Salzburg, Hallein“.
  Auch die Hauptüberschrift der Startseite nennt das Einsatzgebiet.
- **Drei Ortsseiten:** `/gebaeudereinigung-salzburg/`, `/gebaeudereinigung-hallein/` und
  `/gebaeudereinigung-tennengau/`. Jede hat eigenen Text, die Leistungen, die Orte (Stadt Salzburg, Anif,
  Grödig, Elsbethen und alle 13 Gemeinden des Tennengaus) und häufige Fragen. Verlinkt sind sie aus Menü,
  Fußzeile, Startseite und jeder Leistungsseite; jede Leistungsseite hat unten den Abschnitt „… in Salzburg,
  Hallein und im Tennengau“.
- **Häufige Fragen auf jeder Leistungsseite:** vier bis fünf kurze Antworten, die nur Angaben aus dem Text
  der Seite verwenden. Beim Winterdienst steht außerdem eine Kurzfassung der Räum- und Streupflicht nach
  § 93 StVO (mit Link zum Gesetzestext im RIS). Fragen ändern oder ergänzen: in der Seite unter
  `website/seiten/leistungen/` ein weiteres `<details><summary>Frage?</summary><p>Antwort.</p></details>`.
- **Daten für Google (schema.org):** die Firma als „LocalBusiness“ mit Adresse, Telefon, Logo und
  Einsatzgebiet (Bezirk Hallein und jeder Ort einzeln), jede Leistung als „Service“ mit Einsatzgebiet,
  dazu Brotkrumen. Prüfen lässt sich das nach dem Start mit dem Google-Test für Rich-Suchergebnisse.
- **Technik, die Google mitbewertet:** schnell (Lighthouse 100 in allen vier Bereichen), gut auf dem Handy,
  HTTPS, Sitemap, saubere Weiterleitungen von den alten Adressen.

- **Ratgeber** (`/ratgeber/`): sechs Artikel für Fragen, die Kunden vor einem Auftrag suchen – Räum- und
  Streupflicht nach § 93 StVO (mit Strafe, Haftung, Checkliste), Unterhalts-, Grund- und Sonderreinigung im
  Vergleich, wovon die Kosten abhängen, worauf man bei der Wahl eines Reinigungsunternehmens achtet (persönlich
  geschrieben: erstes Gespräch, Besichtigung, Ansprechperson, Vertrauen; das Gewerberecht nur kurz –
  Gebäudereinigung ist ein Handwerk nach § 94 Z 13 GewO, die Hausbetreuung laut Ampelkarte der
  Wirtschaftskammer enger gefasst) und was man von einer guten Reinigung erwarten darf (Voll-, Teil- und
  Sichtreinigung, was extra vereinbart wird, wie man Qualität prüft). Dazu Hausbetreuung und
  Betriebskosten: was laut § 23 MRG dazugehört, wer zahlt (MRG voll anwendbar: Betriebskosten nach
  Nutzfläche, §§ 17, 21; frei finanzierte Neubauten nach dem 30. 6. 1953 und vermietete Eigentumswohnungen
  in Häusern nach dem 8. 5. 1945: Mietvertrag, § 1 Abs. 4; Wohnungseigentum: Miteigentumsanteile, § 32 WEG),
  Hausbesorgergesetz nur noch für Verträge vor dem 1. 7. 2000 (§ 31 Abs. 5 HbG). Auf der Übersicht ein
  Einstieg nach Lesergruppe (Hausverwaltung, Betrieb, schon Kunde).
  Gesetze nachgelesen im RIS (Dezember 2026). Verlinkt aus Menü, Fußzeile, Startseite und den passenden
  Leistungsseiten.
- **Zahlen in den Ratgebern** (Stand 10. 12. 2026, alles auf wko.at nachgelesen): KV-Stundenlöhne 2026
  (Lohngruppe 6 Unterhaltsreinigung 12,37 €, Lohngruppe 1 Facharbeiter 15,12 €), ab 1. 1. 2027 neue
  Lohngruppe 4 Unterhaltsreinigung mit mindestens 12,73 € (höher, wenn die Inflation über 2,8 % lag);
  Urlaubszuschuss und Weihnachtsremuneration je ein Monatsentgelt (§ 13 Rahmen-KV), Nachtzuschlag 50 %
  von 21 bis 6 Uhr (§ 10); m²-Höchstwerte aus der ÖNORM D 2050:2017, Anhang C zum Rahmen-KV (Büro
  Vollreinigung 180, Sichtreinigung 450, Nassräume Vollreinigung 60 m²/h); Arbeitskosten über 75 % des
  Umsatzes laut WKO-Leitfaden für Auftraggeber. **Jedes Jahr im Jänner** die Löhne im Kosten-Ratgeber
  prüfen und `"geaendert"` setzen.

**So schreiben wir (damit es nicht nach KI oder Werbeagentur klingt):**

- Konkret statt Floskel: nicht „zuverlässiger Partner“, „maßgeschneiderte Lösungen“, „transparentes Angebot
  ohne versteckte Kosten“, „professionell und effizient“, sondern was wir wirklich tun („Im Angebot steht jede
  Leistung einzeln, mit Häufigkeit“).
- Kurze Sätze. Gedankenstriche nur ausnahmsweise; meist passt ein Punkt oder ein Komma.
- Überschriften ohne das Schema „Begriff: Erklärung“ und ohne „auf einen Blick“. Kein „Kurz gesagt:“.
- Fettdruck nur in Listen, nicht im Fließtext.
- Gleiche Fragen auf verschiedenen Seiten nicht mit demselben Satz beantworten.
- Ruhig österreichisch: Stiege, Ordination, Mistkübel, in der Früh, untertags.
- Über Cleanos nur, was stimmt. Lieber eine Angabe weglassen als etwas versprechen.

**Für KI-Suchen (ChatGPT, Google-KI-Übersichten, Perplexity, Copilot):** Diese Dienste lesen Seiten und
zitieren, was klar und belegt dasteht. Dafür:

- Jede Seite beginnt mit einem Satz, der die Frage direkt beantwortet (in den Ratgebern der erste Satz,
  auf der Startseite „Die Cleanos GmbH ist ein Meisterbetrieb …“).
- Häufige Fragen stehen sichtbar auf der Seite und zusätzlich als Daten (`FAQPage`), automatisch aus dem
  sichtbaren Text erzeugt. Google zeigt dafür seit 2023 nur noch selten eigene Suchergebnisse, die Daten
  helfen aber Programmen, Frage und Antwort zuzuordnen.
- Ratgeber haben Datum und Herausgeber (`Article`), die Firma Mitarbeiterzahl, Gründung und Fachgebiete.
- `/unternehmen/` hat „Cleanos auf einen Blick“: alle Fakten an einer Stelle (aus `firma.json`).
- `llms.txt` im Hauptordner: Kurzprofil mit allen Leistungen, Gebieten und Artikeln als Markdown (Vorschlag
  von llmstxt.org; ob ihn ein Dienst nutzt, ist offen, er kostet nichts).
- `robots.txt` sperrt keine Suchmaschine und keinen KI-Dienst aus. Wer KI-Training ausschließen will, ohne
  in KI-Suchen zu fehlen, kann dort z. B. `GPTBot` und `Google-Extended` sperren und `OAI-SearchBot` erlauben.
- Am meisten zählt, was andere über Cleanos schreiben: Google-Bewertungen, Einträge bei WKO und Herold,
  Erwähnungen auf Seiten aus der Region – mit überall gleichen Firmendaten.

**Was nur Sie tun können (wirkt bei Suchen mit Ort am meisten):**

1. **Google-Unternehmensprofil** (business.google.com): bestätigen bzw. übernehmen. Dort eintragen:
   - eine passende Hauptkategorie aus der Liste (nach „Gebäudereinigung“ bzw. „Reinigung“ suchen) und
     Zusatzkategorien für Hausbetreuung, Fensterreinigung und Winterdienst;
   - als Einzugsgebiet die Stadt Salzburg, Hallein und die Tennengau-Gemeinden;
   - die Leistungen, die Öffnungs- bzw. Bürozeiten (gleich wie in `firma.json` → `oeffnungszeiten`) und als
     Website `https://www.cleanos.at/`.
   Danach regelmäßig echte Fotos (Team, Fahrzeuge, Objekte) und ab und zu einen Beitrag veröffentlichen.
   **Alle Texte dafür (Beschreibung, Kategorien, Leistungen, Beiträge) stehen fertig in `google-profil.md`.**
2. **Bewertungen:** Nach jedem Auftrag Kunden und Hausverwaltungen um eine Google-Bewertung bitten und auf
   jede Bewertung antworten. Dafür gibt es die feste Adresse www.cleanos.at/bewertung, die direkt zu Google
   führt (Link aus dem Profil in `firma.json` → `bewertung` eintragen, dann ohne Umweg ins Bewertungsfenster), und die Bewertungskarte mit QR-Code in `druck/` zum Ausdrucken
   oder für die Rechnung; Vorlagen für Anfrage und Antworten in `google-profil.md`. Alle fragen, nicht nur
   die Zufriedenen. Keine gekauften, getauschten oder selbst geschriebenen Bewertungen: Google löscht sie,
   und sie sind nach dem UWG verboten.
3. **Überall gleiche Firmendaten:** Name, Adresse und Telefon genau wie auf der Website (Cleanos GmbH,
   Wiestal Landesstraße 45, 5400 Hallein, +43 6245 21 901) im Google-Profil, bei WKO Firmen A–Z, Herold,
   Facebook, Instagram und in Branchenverzeichnissen. Alte oder abweichende Einträge korrigieren.
4. **Profile verlinken:** die Adressen des Google-Profils und der Social-Media-Seiten in `firma.json` →
   `profile` eintragen. Sie erscheinen dann in der Fußzeile und in den Daten für Google (`sameAs`).
5. **Links von anderen Seiten:** Eintrag bei WKO und Landesinnung, Partnerfirmen, Kunden und
   Hausverwaltungen, Gemeinden, Vereine (z. B. Sponsoring). Ein Link von einer Seite aus der Region zählt
   mehr als viele Verzeichniseinträge.
6. **Google Search Console und Bing Webmaster Tools:** Website bestätigen (per DNS), Sitemap einreichen und
   nach einigen Wochen nachsehen, bei welchen Suchwörtern Cleanos erscheint und wo noch Text fehlt.
7. **Echte Fotos und Referenzen:** Bilder von Einsätzen in Salzburg, Hallein und im Tennengau wirken
   besser als Stockfotos. Kunden und Objekte nur mit deren Zustimmung nennen.
8. **Orte prüfen:** In `firma.json` → `einsatzorte` stehen alle Orte, die auf der Seite und in den Daten
   für Google genannt werden. Nur Orte stehen lassen, in denen Cleanos wirklich arbeitet.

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

- **Sicherheit** (`.htaccess`): Content-Security-Policy ohne Skripte, nur die eingebetteten Stylesheets
  (per Hash, einer je CSS-Zuschnitt), eigene Bilder und die eigene Schrift; `script-src 'inline-speculation-rules'`
  erlaubt allein die Vorlade-Regeln (Daten, kein ausführbarer Code), alle anderen Skripte blockiert der Browser; HTTPS erzwungen (mit HSTS), `cleanos.at` → `www.cleanos.at`,
  nosniff, Referrer- und Permissions-Policy. Alte WordPress-Pfade (`/wp-admin`, `/wp-login.php`,
  `/xmlrpc.php` …) antworten mit „410 Gone“.
- **Formular** (`anfrage.php`, PHP ab 7.4): schickt eine Text-Mail an die Empfänger aus `firma.json`,
  „Antworten“ geht an die anfragende Person. Gegen Spam: unsichtbares Feld, höchstens 5 Anfragen
  je Stunde und Adresse (nur ein Hash der IP-Adresse, nach einem Tag gelöscht), höchstens 3 Links,
  nur von der eigenen Seite. Gespeichert wird nichts. Funktioniert ohne JavaScript.
  Das Anfrageformular steht auf der Kontaktseite und unten auf jeder Leistungsseite (dort ist die Leistung
  schon angehakt, der Knopf im Foto springt zum Formular). In der Mail steht „Gesendet von der Seite“:
  So sehen Sie ohne Statistik-Werkzeug, über welche Seite Anfragen kommen.
- **Suchmaschinen:** Titel und Beschreibung je Seite, `canonical`, `sitemap.xml`, `robots.txt`, `llms.txt`,
  strukturierte Daten (LocalBusiness mit Adresse, Telefon, UID, Leistungen; Service; FAQPage; Article; Brotkrumen),
  Vorschaubild für WhatsApp und soziale Netzwerke (je Seite das Foto oben, `teilen-….jpg`),
  301-Weiterleitungen aller alten Adressen.
- **Barrierefreiheit:** echte Überschriften-Reihenfolge, „Zum Inhalt springen“, sichtbarer Fokus,
  Formularfelder mit Beschriftung, Kontrast mindestens 4,5:1 (große Überschriften 3:1), Menü ohne JavaScript (`<details>`,
  ein Tipp neben die Menüleiste schließt sie), „Bewegung reduzieren“ wird beachtet.
- **Kontakt-Knopf** unten rechts auf jeder Seite, im Stil des Menüs (grüner runder Knopf mit kleinem
  E-Mail-Zeichen): klappt nach oben auf mit Anrufen, E-Mail, „Kontaktieren Sie uns!“ und den Bürozeiten.
  Ohne JavaScript (Popover); daneben tippen, das × oder Esc schließt. Am PC erscheint er erst nach dem ersten
  Scrollen, ganz oben steht der Kontakt-Knopf im Kopf.
- **Bürozeiten** stehen einmal in `firma.json` → `oeffnungszeiten` (z. B. `"Mo": "08:00-17:00"`, Tage ohne
  Eintrag sind geschlossen) und erscheinen von dort im Kopfbild der Startseite, in der Wochenübersicht
  („So erreichen Sie uns“), im Kontakt-Knopf, auf der Kontaktseite, in der Fußzeile und für Google in den
  strukturierten Daten (`openingHoursSpecification`). Ändern sich die Zeiten, auch im Google-Profil ändern.
- **Bewegung** (nur CSS): Beim Laden jeder Seite zoomt das Kopffoto langsam zurück, das blaue Band wischt mit
  schräger Kante (wie die Schräge oben) herein, danach heben sich Titel und Knopf ins Bild; das Foto bleibt dabei
  immer sichtbar, die Ladezeit ändert sich nicht. Beim Scrollen bleibt das Kopffoto hinter dem Band zurück, Fotos
  im Inhalt decken sich mit schräger Kante auf, danach zieht ein Glanz wie auf frisch geputztem Glas darüber
  (am PC auch über einen Knopf, wenn man mit der Maus darauf zeigt). Im grünen Abschluss jeder Seite zieht das
  Foto langsamer vorbei, Überschrift und Kontaktzeile heben sich herein; Ablauf-Schritte und die Zahlen auf der
  Startseite kommen der Reihe nach, die Einsatzorte ziehen beim Scrollen seitlich vorbei, die Balken der
  Bürozeiten wachsen herein. Beim Seitenwechsel bleiben Kopf, Logo und der Kontakt-Knopf stehen. Fragen und Menügruppen gleiten auf, das Menü fährt von rechts herein. In Ratgeber-Artikeln zeigt
  eine dünne grüne Leiste oben, wie weit man gelesen hat. Browser, die das nicht können, zeigen alles wie bisher;
  bei „Bewegung reduzieren“ gibt es keine Bewegung.
