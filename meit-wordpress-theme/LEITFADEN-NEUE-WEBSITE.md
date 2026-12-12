# Leitfaden: Eine Website auf ME-IT-Niveau bauen (für cleanos.at)

Dieser Leitfaden fasst zusammen, wie die neue www.meit.at entstanden ist: Ziele, Regeln, Technik, Prüfabläufe und alles, was
dabei schiefgegangen ist und wie es gelöst wurde. Er ist so geschrieben, dass ein neuer Chat ihn lesen und **cleanos.at in
derselben Qualität** bauen kann.

Stand: 7. Dezember 2026 · Vorlage: ME-IT-Theme 2.26.4 (Ordner `meit-wordpress-theme/` auf dem Branch `ccr-4a087f74-93zyjc`
im Repo `officemeitat-ui/new`).

---

## 1. Start-Prompt für den neuen Chat (zum Kopieren)

> Den neuen Chat mit dem Repo **officemeitat-ui/new** starten. Dann diesen Text einfügen und die Klammern ausfüllen.
> Anhänge: Original-Logo (am besten SVG oder PNG mit transparentem Hintergrund), eigene Fotos, Impressum-Daten.

```text
Wir bauen die neue Website www.cleanos.at als eigenes WordPress-Theme „cleanos“ – in derselben Qualität wie die
neue meit.at. Ziel: die beste Website der Branche in Salzburg – SEO, GEO (KI-Suche), Design, Effekte, Inhalt.

1. Hol dir zuerst den Branch mit der Vorlage und lies den Leitfaden komplett:
   git fetch origin ccr-4a087f74-93zyjc
   git show origin/ccr-4a087f74-93zyjc:meit-wordpress-theme/LEITFADEN-NEUE-WEBSITE.md
   Das ME-IT-Theme (meit-wordpress-theme/meit/) ist die technische Vorlage: Aufbau, Importer, SEO-Modul,
   Baukasten, Prüf-Werkzeuge (meit-wordpress-theme/qa-werkzeuge/). Inhalte, Texte und Marke von ME-IT NICHT übernehmen.
2. Die Cleanos-Farben und Gestaltungsregeln stehen schon im Repo (Cleanos App): README.md Abschnitt
   „Das Cleanos-Design folgt den Gestaltungsregeln von www.cleanos.at“ und themes/cleanos.css. Prüfe sie gegen
   die aktuelle www.cleanos.at.
3. Analysiere die bestehende www.cleanos.at: alle Seiten, Texte, Bilder, Plugins, Rechtstexte. Nichts darf verloren gehen.
4. Lege die Arbeit im neuen Ordner cleanos-wordpress-theme/ an. Release-Stände mit Versionsnummer, README mit
   „Neu in …“ und „Update auf …“, ZIP zum Hochladen, statische Vorschau als ZIP für mich.

Verbindliche Regeln (Details im Leitfaden, Abschnitt 3):
- Keine erfundenen Fakten: keine Kundenstimmen, Zahlen, Preise, Zertifikate, Reaktionszeiten, Auszeichnungen.
  Was fehlt, als „[Hier: …]“ markieren und mich fragen.
- Original-Logo unverändert überall (Kopf, Fuß, Favicon, Login, Vorschaubild, Schema, Theme-Bild) – nie nachzeichnen.
- Natürliches österreichisches Deutsch, „Sie“, kurze Sätze, keine Werbefloskeln.
- Österreichisches Recht: Impressum nach § 5 ECG, § 25 MedienG, § 63 GewO; kein OS-Plattform-Link; DSGVO
  (Schriften lokal, Karten und Videos mit 2-Klick, keine Tracker ohne Einwilligung).
- Heller, ruhiger Stil, Barrierefreiheit (WCAG AA), alle Effekte abschaltbar, schnell (Lighthouse ≥ 90 mobil).
- Vor jedem Release der komplette Prüflauf (Leitfaden Abschnitt 8), Funde per Screenshot gegenprüfen.

Firmendaten (bitte ausfüllen):
- Firmenname laut Firmenbuch/GISA: [ … ]  · Rechtsform: [ … ]  · FN/UID: [ … ]
- Adresse: [ … ]  · Telefon: [ … ]  · E-Mail: [ … ]  · Öffnungs-/Bürozeiten: [ … ]
- Gewerbe exakt laut GISA-Auszug: [ … ]  · Behörde (BH/Magistrat): [ … ]  · Kammer/Fachgruppe: [ … ]
- Geschäftsführung / Ansprechpartner (mit Foto?): [ … ]
- Leistungen (nur was wirklich angeboten wird): [ … ]
- Einzugsgebiet (Orte/Bezirke): [ … ]
- Zielgruppen (z. B. Büros, Hausverwaltungen, Ordinationen, Industrie, Gemeinden): [ … ]
- Was uns wirklich unterscheidet (belegbar): [ … ]
- Gründungsjahr, Mitarbeitende (nur echte Zahlen, sonst weglassen): [ … ]
- Google-Unternehmensprofil-Link und „Bewertung schreiben“-Link: [ … ]
- Referenzkunden, die genannt werden dürfen (schriftliche Zustimmung!): [ … ]
- Hosting/Zugang zur bestehenden Seite, bestehende Plugins: [ … ]
```

---

## 2. Was vor dem Start bereitliegen sollte (Checkliste für Cleanos)

- [ ] **Original-Logo** als SVG (am besten) oder PNG mit transparentem Hintergrund, mindestens 800 px breit, dazu ggf. eine
      Variante für dunklen Hintergrund. Schriftzug und Claim genau so, wie sie verwendet werden dürfen.
- [ ] **Impressum-Daten** aus GISA-Auszug und Firmenbuch (Gewerbewortlaut wörtlich, Behörde, FN, UID, Kammer).
- [ ] **Leistungsliste** mit je 3–5 Stichworten: Was genau, für wen, wie oft, was ist inklusive, was nicht.
      (Beispiele, *nur wenn angeboten*: Unterhaltsreinigung, Büroreinigung, Glas- und Fensterreinigung, Grundreinigung,
      Bauendreinigung, Teppich-/Polsterreinigung, Stiegenhausreinigung, Hausbetreuung, Winterdienst, Mattenservice,
      Sonderreinigungen.)
- [ ] **Eigene Fotos**: Team bei der Arbeit (mit Einverständnis), Fahrzeuge, Maschinen, Vorher/Nachher (nur Objekte, die
      gezeigt werden dürfen, keine Kundendaten, keine Kennzeichen ohne Zustimmung). Querformat, mindestens 1600 px breit.
- [ ] **Echte Kundenstimmen** nur mit schriftlicher Zustimmung, sonst stattdessen der Google-Bewertungen-Link.
- [ ] **Zertifikate/Mitgliedschaften** nur mit Beleg (z. B. Urkunde, Mitgliedsliste) – sonst nicht erwähnen.
- [ ] **Zugang** zur bestehenden Website (Admin), zum Hosting und zu Cloudflare/DNS falls vorhanden.
- [ ] **Google-Unternehmensprofil**: Link, Kategorien, Öffnungszeiten.
- [ ] **Mitbewerber** (3–5 Websites in der Region), um Lücken zu finden und besser zu sein.
- [ ] **Ziele**: Was soll ein Besucher tun? (Angebot anfragen, anrufen, Besichtigung vereinbaren, Bewerbung schicken?)
- [ ] **Stellenangebote/Recruiting**: In der Reinigungsbranche oft genauso wichtig wie Kundenanfragen – eigene
      Karriere-Seite mit echten offenen Stellen und KV-Hinweis (Pflichtangabe zum Mindestentgelt in Stellenanzeigen, § 9 Abs. 2 GlBG).

---

## 3. Verbindliche Regeln

### 3.1 Wahrheit vor Wirkung
- **Nichts erfinden.** Keine Kundenstimmen, Kundenzahlen, Prozentangaben, Preise, Reaktionszeiten, Garantien, Zertifikate,
  Auszeichnungen, Gründungsjahre. Fehlt etwas, steht im Entwurf „[Hier: …]“ und der Editor warnt beim Veröffentlichen.
- **Zahlen nur mit Quelle und Stand-Datum** („Stand Dezember 2026“) und einer Liste in der README, was jährlich zu prüfen ist.
- Konnte eine Quelle nicht geöffnet werden, steht das in der README („Zahlen aus Auszügen, bitte im Original prüfen“).
- **KI-Bilder** sind im Alt-Text als „(Symbolbild)“ gekennzeichnet; eigene Fotos haben Vorrang.
- **Logos von Kunden** nur mit Zustimmung.

### 3.2 Marke
- **Original-Logo unverändert** an allen Stellen: Kopfleiste, Fußzeile, Intro, Favicon (32/180/192 px auf weißem Quadrat),
  WordPress-Login, Vorschaubild für Facebook/LinkedIn/WhatsApp (Open Graph), `logo` in den strukturierten Daten,
  Theme-Vorschaubild `screenshot.jpg`, Grafiken in Seitenköpfen. **Nie** ein nachgebautes Symbol als Ersatz.
  (Lehre aus ME-IT: Ein nachgezeichneter Ring statt des echten Logos ist dem Kunden sofort aufgefallen.)
- Ein im Customizer hochgeladenes Logo hat Vorrang vor der Theme-Datei (`get_theme_mod('custom_logo')`).
- Markenfarben **sanft** einsetzen: Die kräftige Markenfarbe wirkt großflächig schnell „aggressiv“. Bei ME-IT wurde das
  Türkis per `color-mix()` zu gut zwei Dritteln mit kühlem Grau gemischt. Für Cleanos: Blau `#0C6CB4` für Knöpfe/Links,
  Grün `#9CC654` **nie als Schrift auf Weiß** (zu wenig Kontrast), Nachtblau `#0E2433` für dunkle Flächen – siehe
  `themes/cleanos.css` auf dem Hauptzweig.

### 3.3 Sprache
- Österreichisches Deutsch (Jänner, heuer nur sparsam, „Sie“), kurze Sätze, aktive Verben, keine Floskeln
  („innovativ“, „ganzheitlich“, „Ihr kompetenter Partner“).
- Jede Seite beginnt mit einer **„Kurz gesagt“-Antwort** in 2–3 Sätzen: wer, was, wo, für wen. Genau diese Sätze zitieren
  Google und KI-Assistenten.
- Fachbegriffe beim ersten Vorkommen erklären.
- **Geschützte Leerzeichen**: „z. B.“, „§ 63 GewO“, „5400 Hallein“, „10 m²“, Zahlen mit Einheit, Telefonnummern.
- Persönliche Stimme: „Tipps von [Name]“ mit echtem Erfahrungswissen statt allgemeiner Ratschläge.

### 3.4 Österreichisches Recht (kein Ersatz für Rechtsberatung – Entwurf zur Prüfung)
- **Impressum** nach § 5 ECG, § 25 MedienG und § 63 GewO: Name, Rechtsform, Sitz, Anschrift, Kontakt, FN + Firmenbuchgericht,
  UID, Gewerbe (wörtlich laut GISA), Gewerbebehörde, Kammer/Fachgruppe, anwendbare Rechtsvorschriften (GewO, ris.bka.gv.at),
  Blattlinie/Grundlegende Richtung.
- **Kein Link zur OS-Plattform** – die EU-Plattform ist seit 20.07.2025 eingestellt. Auch in AGB entfernen.
- Schlichtungsstelle nur nennen, wenn man sich einer angeschlossen hat (§ 19 AStG).
- Alte Texte prüfen: Verweise auf **deutsches** Recht (§ 5 TMG/DDG, „deutsches Urheberrecht“) korrigieren.
- **DSGVO**:
  - Schriften selbst hosten (keine Google-Fonts-Verbindung).
  - Google Maps, YouTube, Bewertungs-Widgets nur mit **2-Klick-Lösung**.
  - Keine Tracker ohne Einwilligung; Cookie-Banner nur so groß wie nötig.
  - Formular-Spamschutz (z. B. Cloudflare Turnstile) in der Datenschutzerklärung nennen und im Cookie-Banner als essenziell führen.
  - Datenschutz-Baustein „Technik dieser Website“ mitliefern.
- **Barrierefreiheitsgesetz (BaFG)**: gilt seit 28.06.2025 u. a. für Online-Dienstleistungen an Verbraucher
  (z. B. Online-Buchung/-Bestellung). Kleinstunternehmen sind teilweise ausgenommen – prüfen, wenn es eine Buchungsfunktion gibt.
  Unabhängig davon: WCAG AA einhalten.
- **Rechtstexte (AGB, Datenschutz, Cookie-Richtlinie) beim Import nie automatisch überschreiben** – nur neu anlegen,
  wenn es sie noch nicht gibt.

---

## 4. Architektur (so ist das ME-IT-Theme gebaut)

| Baustein | Umsetzung | Datei(en) im ME-IT-Theme |
|---|---|---|
| Eigenes Theme, **kein Page-Builder** | Klassisches Theme mit Gutenberg-Blöcken, `theme.json`, eigene Block-Stile und Vorlagen | `style.css`, `theme.json`, `functions.php`, `inc/blocks.php` |
| **Inhalte als Code** | Jede Seite ist eine PHP-Definition aus Blöcken (Hilfsfunktionen `meit_b_*`). Der Importer legt sie an | `content/pages.php`, `content/page-*.php`, `content/posts.php`, `content/helpers.php` |
| **Importer mit Sicherheitsschaltern** | Admin-Seite „Inhalte“: einzeln anhaken, „Vorhandene überschreiben“ nur bewusst, Revision vor jedem Überschreiben, Rechtstexte geschützt, Beiträge als Entwurf oder sofort veröffentlicht | `inc/importer.php` |
| **Updates ohne Datenverlust** | Migrationen laufen einmal pro Version (`admin_init`, Option mit Versionsstand) und ändern nur Werte, die **noch genau dem alten Standard entsprechen** | `inc/updates.php` |
| **Firmendaten an einer Stelle** | Customizer „Firmendaten“: Name, Adresse, Telefon, Gewerbe, Öffnungszeiten, Google-Links. Impressum, Fußzeile, Schema, llms.txt lesen nur von dort | `inc/options.php` |
| **Bilder-Pipeline** | Originale → WebP (verkleinert auf die nötige Breite, ohne Metadaten) mit sprechenden Dateinamen, Alt-Text und Titel in `media.json`; Import in die Mediathek; Beitragsbild = Seitenkopf | `content/media/`, `inc/media.php` |
| **SEO-Modul** | Titel, Beschreibung (mit Kürzung an Wortgrenze), Canonical, Open Graph, JSON-LD (LocalBusiness, Person, Service, WebPage mit Änderungsdatum, BreadcrumbList, FAQPage, BlogPosting), Sitemaps, `/llms.txt` | `inc/seo.php` |
| **Baukasten im Editor** | Seitenleiste „Animation & Sichtbarkeit“ an jedem Block, eigene Blöcke (Ansprechpartner, Kontaktkarte, Anfrage-Assistent, Bewertungen, Karte, FAQ …), 30+ Vorlagen, Seiten aus Vorlage mit Platzhalter-Warnung, „Abschnitt bearbeiten“ direkt auf der Website | `inc/builder.php`, `inc/baukasten.php`, `assets/js/editor*.js` |
| **Effekte** | Eigene kleine Animations-Engine (IntersectionObserver), Lenis für weiches Scrollen am Computer, View Transitions. Alles aus bei „Bewegung reduzieren“, per Customizer und per Besucher-Schalter „Animationen“ in der Fußzeile. Ohne JavaScript ist alles sichtbar | `assets/js/motion.js`, `assets/css/motion.css` |
| **Formular ohne Plugin** | Anfrage-Assistent in drei Schritten, Mails über `wp_mail`, Turnstile-Spamschutz, „Antworten“ geht an den Absender | `inc/anfrage.php`, `inc/cloudflare.php` |
| **Kontakt-Button** | Schwebender Knopf (Anruf, WhatsApp, E-Mail, Anfrage) – ersetzt Chat-Plugins, lädt nichts von Dritten | `template-parts/` |
| **Sicherheit** | XML-RPC aus, keine Versionsnummer, keine Benutzernamen über `?author=` oder Sitemap | `inc/setup.php` |
| **Tempo** | 2 blockierende CSS-Dateien, Rest nachgeladen; Effekte erst kurz vor dem Hineinscrollen vorbereitet; Bilder mit korrektem `srcset`/`sizes`, `loading="lazy"` außer im ersten Bildschirm, `fetchpriority="high"` fürs Kopfbild | `inc/setup.php`, `assets/` |

**Für Cleanos übernehmen:** Grundgerüst, Importer, Updates, Firmendaten, Bilder-Pipeline, SEO-Modul, Baukasten, Effekt-Engine,
Formular, Kontakt-Button, Prüf-Werkzeuge. **Nicht übernehmen:** IT-spezifische Werkzeuge (Sicherheits-Check, NIS2,
Phishing-Test …), Texte, Bilder, Farben, Logo.

**Passende eigene Werkzeuge für eine Reinigungsfirma** (Ideen, nur wenn Cleanos das will – ohne erfundene Preise):
- **Angebots-Assistent** in Schritten: Objektart → Fläche/Räume → Intervall → Wunschtermin für Besichtigung → Kontakt.
  Kein Preis, sondern eine saubere Anfrage, mit der Cleanos sofort ein Angebot erstellen kann.
- **Reinigungsplan-Vorschau**: Was wird bei täglicher/wöchentlicher Unterhaltsreinigung typischerweise gemacht
  (nur mit Cleanos' echtem Leistungsverzeichnis).
- **Einzugsgebiet-Karte** mit den Orten, in denen Cleanos wirklich arbeitet.
- **Winterdienst-Seite** mit Hinweis auf Anrainerpflichten (§ 93 StVO, mit Quelle) – falls angeboten.
- **Karriere** mit echten offenen Stellen und schneller Kurzbewerbung (Handy-tauglich, ohne Lebenslauf-Pflicht).

---

## 5. Seitenaufbau (Vorlage für jede Leistungsseite)

1. **Seitenkopf**: H1 mit Ort („Büroreinigung in Salzburg und Hallein“), ein Satz Nutzen, zwei Knöpfe (Anfrage / Anruf),
   echtes Foto oder ruhige Grafik.
2. **„Kurz gesagt“-Kasten**: 2–3 Sätze Antwort (wer, was, wo, für wen).
3. **Das Problem / die Situation des Kunden** in seinen Worten.
4. **Leistungen** als Karten oder Häkchen-Liste: was genau gemacht wird.
5. **Ablauf** in 3–5 Schritten (Besichtigung → Angebot → Start → Kontrolle).
6. **Preise ehrlich**: wovon der Preis abhängt – ohne erfundene Zahlen.
7. **Tipps von [Name]** aus der Praxis.
8. **FAQ** (4–6 echte Fragen) → erzeugt automatisch FAQ-Schema.
9. **Einzugsgebiet** mit Orten (für lokale Suche).
10. **Kontaktband** und **Autorbox** „zuletzt geprüft am …“ (Person-Schema, Aktualität).

**Ratgeber-Artikel** (Blog): zuerst die kurze Antwort, dann Schritte, eine **Checkliste zum Abhaken**, FAQ, Quellen mit
Stand-Datum, interne Links zu passenden Leistungen. Ein Artikel pro Monat zu echten Kundenfragen reicht.

---

## 6. SEO- und GEO-Checkliste (jede Seite)

- Titel ≤ 60 Zeichen, mit Leistung + Ort + Marke.
- **Beschreibung 140–155 Zeichen**, ganze Sätze. Zu lange Texte werden **an der Wortgrenze** gekürzt (bei ME-IT wurden
  9 Seiten mitten im Wort abgeschnitten – siehe `meit_shorten_description()` in `inc/seo.php`).
- Genau **eine H1**, Überschriften ohne Sprünge (H2 → H3).
- Sprechende URL (`/bueroreinigung-salzburg/`), interne Links mit beschreibendem Text.
- Alt-Texte beschreiben, was zu sehen ist (nicht „Bild1“, nicht Keyword-Listen).
- JSON-LD gültig: LocalBusiness (mit `areaServed`, `openingHoursSpecification`, `logo`, `image`), Person,
  Service je Leistung, WebPage mit `dateModified`, BreadcrumbList, FAQPage.
- `sameAs`: Google-Profil, LinkedIn, Facebook, WKO Firmen A–Z.
- **`/llms.txt`**: automatisches Kurzprofil (Leistungen, Einzugsgebiet, Kontakt, wichtigste Seiten) für KI-Suchen.
- Sprache `de-AT`, `hreflang` nur bei echten Sprachversionen.
- **Cloudflare**: „Block AI bots“/AI Crawl Control prüfen – bei neuen Domains standardmäßig an, dann taucht die Seite
  in ChatGPT/Perplexity/Claude-Antworten nicht auf.
- **Außerhalb der Website** (zählt für Platz 1 genauso): Google-Unternehmensprofil vollständig, echte Bewertungen aktiv
  einholen und beantworten, gleiche Firmendaten überall (WKO, Herold, Bing Places, Apple Business Connect), Links aus
  der Region, Search Console + Bing Webmaster Tools mit Sitemap.

---

## 7. Design-Regeln

- Heller, ruhiger Grundstil, viel Weißraum, Markenfarbe sparsam (Knöpfe, Links, Akzente).
- **Kontrast WCAG AA** für jeden Text – auch Texte auf Fotos, in Animationen und in Zwischenzuständen beim Scrollen.
- Mindestgrößen: Fließtext 16–18 px, Beschriftungen in Grafiken am Handy **mindestens ~10,5 px**, Tippflächen ≥ 44 px.
- **Tabellen am Handy als Karten** darstellen, kein seitliches Scrollen (360–1920 px prüfen).
- Bilder: richtiges `srcset` + `sizes` (sonst lädt der Browser ein zu kleines Bild → unscharf), Seitenverhältnis fest
  (kein Springen = CLS 0), Fokus-Punkt bei `object-fit: cover` setzen.
- Effekte mit Maß: Seitenkopf-Bewegung, gestaffeltes Einblenden, Zahlen zählen hoch (nur echte Zahlen!), Statement-Abschnitte,
  Mikro-Effekte an Knöpfen. Intro höchstens einmal pro Sitzung, kurz, darf das Laden nicht bremsen.
- Dunkle Effekt-Abschnitte im hellen Stil nicht schwarz, sondern hell getönt – sonst wirkt die Seite unruhig.
- Druckansicht und „Animationen aus“ mittesten.

---

## 8. Prüfablauf vor jedem Release

Die Werkzeuge liegen in `meit-wordpress-theme/qa-werkzeuge/` (Anleitung: `LIESMICH.md` dort).

1. **Lokale Testseite** mit WordPress + SQLite und `router-gzip.php` (wie echtes Hosting).
2. **Import testen ohne Anmeldung** (`import-lokal.php`) – deckt Inhaltsfilter-Probleme (kses) auf.
3. **Block-Prüfung im Editor** (`validate.js`): Kein Block darf „unerwarteten Inhalt“ melden.
4. **Darstellung** (`audit.js`, Handy 390 px und Desktop 1440 px): Kontrast, unsichtbare Inhalte, Überlauf, Tippflächen,
   JS-Fehler – jede Seite bis ganz unten gescrollt.
5. **Überlauf** (`overflow.js`) bei 360 und 390 px.
6. **Bilder** (`imgscale.js`): Schärfe je Pixeldichte, Verzerrung, Zuschnitt, Dateigröße.
7. **SEO** (`seoaudit.py`): Titel, Beschreibung, H1, Überschriften, Alt, Canonical, JSON-LD, 404-Links, Sprungziele.
8. **Lighthouse** (`lighthouse.sh`): Ziel Performance ≥ 90 mobil, Barrierefreiheit/Best Practices/SEO 100, CLS 0.
9. **Sichtprüfung**: `pageshots.js` für jede geänderte Seite, Handy und Desktop; Screenshots wirklich ansehen.
   **Jeder Messfund wird per Screenshot bestätigt**, bevor repariert wird.
10. **Statische Vorschau** (`export_static.py` → ZIP, `filetest-page.js` + Link-Prüfung): zum Verschicken an den Kunden,
    öffnet ohne Server.
11. **Vorher/Nachher-Bilder** für den Kunden bei sichtbaren Änderungen.

---

## 9. Release- und Live-Ablauf

1. Version in `style.css` und `functions.php` erhöhen (z. B. 1.4.2).
2. README: Zeile „Neu in 1.4.2“ (was, wo, warum) und Abschnitt **„Update auf 1.4.2“** (was der Kunde klicken muss –
   oft nur „ZIP hochladen“). **Erst-Installation und Update getrennt beschreiben.**
3. ZIP bauen (`build-zip.sh`; mit Node.js entstehen dabei die verkleinerten CSS- und JS-Dateien in `assets/dist/`), committen,
   pushen. `assets/dist/` kommt nur ins ZIP, nicht ins Repository.
4. **Immer zuerst auf Staging** (WP Staging oder Subdomain):
   - Backup (z. B. Duplicator) – Archiv **und** Installer auf den eigenen PC laden.
   - Staging-Kopie anlegen, dort Theme hochladen, Firmendaten im Customizer, Inhalte importieren, alte Builder-Plugins
     deaktivieren, alles durchklicken (Handy + PC).
   - Bei Staging: Einstellungen → Lesen → „Suchmaschinen davon abhalten“ an.
5. Live: Backup → dieselben Schritte → Search Console: Sitemap neu einreichen, wichtigste Seiten „Indexierung beantragen“.
6. **Weiterleitungen** (301) von alten URLs, die es nicht mehr gibt – vorher alle alten URLs aus der Sitemap sichern.

---

## 10. Lehren aus dem ME-IT-Projekt (nicht wiederholen)

| Was passiert ist | Lösung / Regel |
|---|---|
| Statt des Original-Logos stand in Grafiken ein nachgebautes Symbol; Login, Favicon und Theme-Vorschaubild zeigten nicht das echte Logo | Original-Logo als Datei überall (Abschnitt 3.2); Checkliste aller Logo-Stellen vor jedem Release |
| `screenshot.jpg` (Theme-Vorschau) war veraltet | Bei Design-Änderungen neu erzeugen |
| Google-Beschreibungen mitten im Wort abgeschnitten | Länge prüfen (`seoaudit.py`), Kürzung an Wort-/Satzgrenze im Code |
| Platzhalter `{{post:slug}}` in Links wurden beim Import ohne `unfiltered_html` vom WordPress-Filter (kses) zerstört | Platzhalter, die den Filter überleben (`#meit-post--slug`), und im zweiten Durchlauf ersetzen; Import immer auch ohne Anmeldung testen |
| Updates hätten vom Kunden geänderte Texte überschrieben | Migrationen ändern nur Werte, die exakt dem alten Standard entsprechen |
| Kunde wusste nicht, was er nach einem Update klicken muss | README „Update auf …“ mit genauen Häkchen; Beschriftung im Importer mit aktueller Artikelliste |
| Türkis wirkte zu aggressiv | Markenfarbe abmischen, große Flächen hell tönen |
| Beschriftungen in Grafiken am Handy zu klein | Mindestgröße messen (`imgscale.js` prüft SVG-Schrift) |
| Bilder unscharf, weil `sizes` falsch war | `srcset`/`sizes` messen, nicht schätzen |
| Texte in Effekt-Abschnitten in Zwischenzuständen schlecht lesbar | Kontrast in mehreren Scroll-Positionen prüfen |
| Rohfotos (mit Metadaten, groß) im Git gelandet | Originalfotos nie committen, nur optimierte WebP ohne EXIF; einmal musste der Git-Verlauf bereinigt werden |
| Altes Impressum mit deutschen Paragrafen, Kammer als Aufsichtsbehörde, OS-Link | Rechtstexte gezielt auf österreichisches Recht prüfen |
| Inhalte der alten Website drohten verloren zu gehen | Abgleich alt ↔ neu: jede alte Seite, jeder Text, jedes Plugin in einer Tabelle |
| Cloudflare blockierte KI-Crawler | Einstellung prüfen (Abschnitt 6) |
| Messwerte waren manchmal Messfehler (Animation noch nicht fertig) | Erst Screenshot, dann reparieren |
| Live-Seite lief noch mit altem Builder – Kunde wollte „einfach testen“ | Staging mit kompletter Erst-Einrichtung beschreiben, nicht nur „ZIP hochladen“ |

---

## 11. Zusammenarbeit mit Claude (was gut funktioniert hat)

- **Screenshots schicken**, wenn etwas komisch aussieht – mit kurzem Satz, was stört („zu aggressiv“, „zu klein“, „original war cooler“).
- **Vorher/Nachher anfordern**, bevor etwas live geht.
- Große Wünsche in **Releases** aufteilen; jeder Release ist getestet, dokumentiert, als ZIP fertig.
- Fakten **nur selbst liefern** (Zahlen, Referenzen, Zertifikate) – Claude markiert Lücken statt zu raten.
- Bei Rechtstexten: Entwurf von Claude, **Prüfung durch WKO/Anwalt**.
- Die statische Vorschau (ZIP) lässt sich ohne Installation am PC öffnen und weitergeben.
