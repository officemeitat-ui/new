# Anleitung: Cookie-Banner, Tag Manager, Google Ads und SEO nach dem Theme-Wechsel

Gilt ab Theme-Version 2.44.0. Reihenfolge: zuerst auf der Staging-Seite, dann live.
Alles hier passiert in WordPress, in Real Cookie Banner (RCB), im Google Tag Manager (GTM), in Google Ads
und in All in One SEO (AIOSEO). Im Theme selbst ist dafür nichts einzustellen.

Stand der Live-Seite, auf dem diese Anleitung aufbaut (Dezember 2026): RCB Pro mit Google Consent Mode
(alles zuerst abgelehnt), GTM und Google Analytics 4 über RCB eingebunden, AIOSEO 5.0.6.2.

---

## 1. Real Cookie Banner aufräumen

### 1.1 Dienste, die nach dem Wechsel nicht mehr gebraucht werden

Erst löschen, wenn das ME-IT-Theme aktiv ist und Colibri Page Builder, Chaty und Contact Form 7 deaktiviert
sind (der Hinweis im Dashboard zeigt, was noch aktiv ist).

| Gruppe | Dienst | Warum weg |
|---|---|---|
| Essenziell | Colibri WP (Einwilligung) | Colibri ist nicht mehr im Einsatz |
| Funktional | Colibri | wie oben |
| Marketing | Colibri WP | wie oben |
| Funktional | Google Fonts | Das Theme liefert alle Schriften vom eigenen Server aus, es geht keine Anfrage an Google |
| Funktional | WordPress Emojis | Das Theme schaltet das Emoji-Skript von WordPress ab |
| Funktional | WordPress-Kommentare | Das Theme zeigt keine Kommentare an |
| Funktional | Google reCAPTCHA | nur, wenn Contact Form 7 deaktiviert ist (das Theme nutzt Cloudflare Turnstile) |

Auch die **Inhaltsblocker** für Contact Form 7, Google Fonts und WordPress Emojis können dann weg.

**Bleiben:** Real Cookie Banner, Wordfence, Cloudflare Turnstile, Google Tag Manager, Google Maps, Google Analytics 4.

Geprüft: Auf allen 54 Seiten geht vor einer Zustimmung **keine einzige Anfrage an einen fremden Server**,
und das Theme setzt **kein Cookie**. Was das Theme im Browser speichert (Hell/Dunkel, „Animationen aus“,
Sicherheitsprofil, Chat-Verlauf usw.), steht im lokalen Speicher und ist im Datenschutz-Abschnitt „Technik dieser
Website“ beschrieben.

### 1.2 Google Maps

Der Karten-Block des Themes erkennt RCB von selbst:

- Ohne Zustimmung: „Karte laden“ lädt die Karte einmal (2-Klick-Lösung), darunter steht der Link
  „in den Cookie-Einstellungen erlauben“.
- Mit Zustimmung zum Dienst **Google Maps** in RCB: Karten laden sofort.
- Der Dienst muss in RCB die Kennung `google-maps` haben (so ist es auf der Live-Seite). Heißt er anders, im
  Theme mit dem Filter `meit_rcb_maps_service` anpassen.

Der Inhaltsblocker „Google Maps“ von RCB greift beim Theme nicht mehr ein. Er darf bleiben.

### 1.3 Google Analytics und Google Ads trennen (wichtig vor dem Start von Anzeigen)

Auf der Live-Seite gibt der Dienst **Google Analytics 4** (Gruppe Statistik) bei Zustimmung alle vier
Consent-Mode-Typen frei: `analytics_storage`, aber auch `ad_storage`, `ad_user_data` und `ad_personalization`.
Wer nur „Statistik“ erlaubt, erlaubt damit auch Werbe-Zwecke. Das passt nicht zusammen.

1. RCB → Dienste → Google Analytics 4 bearbeiten: bei Google Consent Mode nur **`analytics_storage`** lassen.
2. Einen Dienst **Google Ads** in der Gruppe **Marketing** anlegen (aus den Dienst-Vorlagen von RCB, falls
   vorhanden, sonst selbst) und ihm **`ad_storage`, `ad_user_data` und `ad_personalization`** geben.
3. Den Text der Datenschutzerklärung zu Google Ads übernehmen (RCB bietet bei der Vorlage einen an) und am
   besten rechtlich gegenlesen lassen.

### 1.4 Google Analytics nicht doppelt laden

GA4 wird auf der Live-Seite von RCB direkt eingebunden, zusätzlich läuft der Tag Manager. Im GTM-Container
nachsehen, ob dort ein **Google-Tag mit derselben GA4-Messungs-ID** läuft. Wenn ja, zählt GA4 jeden Seitenaufruf
doppelt. Dann **eine** der beiden Einbindungen entfernen. Empfehlung: GA4 nur noch über den GTM (dort laufen
auch die neuen Ereignisse), den eigenen GA4-Dienst in RCB löschen und die Consent-Typen aus 1.3 beim GTM-Dienst
bzw. beim neuen Google-Ads-Dienst hinterlegen.

---

## 2. Neue Ereignisse für Tag Manager, Analytics und Ads

Das Theme schreibt bei diesen Aktionen ein Ereignis in den `dataLayer`, sofern der Tag Manager geladen ist.
Ohne Tag Manager passiert nichts. Es werden **keine persönlichen Daten** übergeben (kein Name, keine
Telefonnummer, keine E-Mail-Adresse, kein Nachrichtentext).

| Ereignis | Wann | Zusatzwerte |
|---|---|---|
| `generate_lead` | Anfrage-Formular erfolgreich gesendet | `meit_formular` = `anfrage` |
| `generate_lead` | Rückruf-Formular erfolgreich gesendet | `meit_formular` = `rueckruf` |
| `meit_kontakt_klick` | Klick auf Telefonnummer, E-Mail-Adresse oder WhatsApp | `meit_kanal` = `telefon` / `email` / `whatsapp`; `meit_ort` = `kopfzeile` / `kontakt-button` / `fusszeile` / `inhalt` |
| `meit_chat_start` | Besucher stimmt dem KI-Chat zu und startet ihn | – |

Getestet: alle Ereignisse an allen Stellen, auch ohne Tag Manager (dann ohne Fehler und ohne Wirkung).

### 2.1 Im Google Tag Manager

1. **Variablen** → Neu → Typ „Datenschichtvariable“: `meit_formular`, `meit_kanal`, `meit_ort` (je eine Variable,
   Name der Datenschichtvariable genau so).
2. **Trigger** → Neu → Typ „Benutzerdefiniertes Ereignis“:
   - „Anfrage oder Rückruf“: Ereignisname `generate_lead`
   - „Telefon-Klick“: Ereignisname `meit_kontakt_klick`, auslösen bei „Einige benutzerdefinierte Ereignisse“:
     `meit_kanal` ist gleich `telefon`
   - „Kontakt-Klick (alle)“: Ereignisname `meit_kontakt_klick`
   - „Chat gestartet“: Ereignisname `meit_chat_start`
3. **Tags**
   - GA4-Ereignis `generate_lead` mit Parameter `formular` = `{{meit_formular}}`, Trigger „Anfrage oder Rückruf“
   - GA4-Ereignis `kontakt_klick` mit `kanal` = `{{meit_kanal}}` und `ort` = `{{meit_ort}}`, Trigger „Kontakt-Klick (alle)“
   - GA4-Ereignis `chat_start`, Trigger „Chat gestartet“
   - **Conversion-Verknüpfung** (Google Ads), Trigger „All Pages“, falls noch nicht vorhanden
   - **Google Ads Conversion-Tracking** (siehe 3.1), je Conversion ein Tag
4. Consent: Google-Tags im GTM beachten den Consent Mode von selbst. Nichts zusätzlich einstellen.
5. **Vorschau** (Tag Assistant) starten, im Banner zustimmen und testen: Telefonnummer anklicken (Anruf am Handy
   abbrechen), einen Rückruf mit „TEST – bitte ignorieren“ senden. Die Ereignisse müssen links in der Liste
   erscheinen und die Tags auslösen. Erst dann **Senden/Veröffentlichen**.

### 2.2 In Google Analytics 4

Unter Verwaltung → Datenanzeige → Ereignisse `generate_lead` (und auf Wunsch `kontakt_klick`) als
**Schlüsselereignis** markieren. Die Ereignisse erscheinen dort erst, wenn sie einmal ausgelöst wurden.
Für Berichte nach Formular oder Kanal: unter „Benutzerdefinierte Definitionen“ die Parameter `formular`,
`kanal` und `ort` als Dimensionen anlegen.

---

## 3. Google Ads

### 3.1 Conversions

In Google Ads unter Ziele → Conversions eine neue Conversion-Aktion für die Website anlegen, manuell einrichten
und „Google Tag Manager verwenden“ wählen (Conversion-ID und -Label kommen in den Tag aus 2.1):

| Conversion | Trigger im GTM | Einstellung |
|---|---|---|
| Anfrage (Formular und Rückruf) | „Anfrage oder Rückruf“ | **primär**, Zählung „eine“ |
| Telefon-Klick auf der Website | „Telefon-Klick“ | **sekundär**, Zählung „eine“ – ein Klick ist noch kein Gespräch |

Werte: nur eintragen, wenn du einen echten Durchschnittswert pro Anfrage kennst, sonst „keinen Wert“.
Für Anrufe direkt aus der Anzeige die **Anruf-Erweiterung (Anruf-Asset)** mit der Firmennummer verwenden und
dort „Anrufe als Conversion“ ab einer Mindestdauer einstellen. Auf der Website **keine Weiterleitungsnummer**
von Google verwenden: Die Nummer muss überall gleich bleiben (Website, Google-Profil, Herold, WKO).

### 3.2 Welche Seite für welche Anzeigengruppe

Nur vorhandene Seiten, alle mit Telefon, Rückruf und Kontakt-Abschluss. Suchbegriffe sind Vorschläge zum Prüfen
im Keyword-Planer, keine Zusagen.

| Anzeigengruppe | Zielseite | Suchbegriffe (Beispiele) |
|---|---|---|
| IT-Betreuung Firmen | `/it-betreuung-tennengau/` | IT Betreuung Hallein, IT Dienstleister Salzburg, IT Firma Tennengau |
| Ordinationen | `/it-fuer-ordinationen/` | IT Ordination Salzburg, Praxis IT Betreuung |
| Firewall / IT-Sicherheit | `/securepoint-firewall-it-security/` | Firewall Salzburg, Securepoint Partner Salzburg |
| EDR, MDR & SOC | `/edr-mdr-soc/` | EDR Salzburg, MDR KMU Österreich |
| Backup | `/cloud-backup-disaster-recovery/` | Backup Lösung Firma Salzburg, Datensicherung Unternehmen |
| Microsoft 365 / Server | `/windows-server-office-365/` | Microsoft 365 Betreuung Salzburg, Windows Server Betreuung |
| IT-Notfall | `/it-notfall/` | IT Notfall Salzburg, Computer Notdienst Hallein |
| Privatkunden | `/pc-laptop-service/` | PC Reparatur Hallein, Laptop Service Salzburg |
| Drucker | `/drucker-plotter-service-hallein-salzburg/` | Drucker Service Hallein, Plotter Service Salzburg |

Hinweise:

- **Anzeigentexte nur mit dem, was auf der Zielseite steht.** Keine Reaktionszeiten, Preise oder „24/7“,
  die die Website nicht nennt. Das gilt besonders für den IT-Notfall.
- **Werbezeiten** an die Öffnungszeiten anlehnen (Mo–Do 07:30–16:30, Fr 07:30–13:30), sicher für Anruf-Assets.
- **Region**: Hallein, Tennengau, Stadt Salzburg und Umgebung (die Orte aus dem Einzugsgebiet), bei den
  Standortoptionen „Präsenz“ statt „Präsenz oder Interesse“ wählen.
- **Ausschließende Keywords** (Vorschlag): jobs, stellenangebot, lehre, lehrstelle, ausbildung, gehalt, kurs,
  studium, gratis, kostenlos download, wikipedia.
- Links mit `gclid` und `utm_…` funktionieren auf allen Seiten, die Canonical-Adresse bleibt sauber.

---

## 4. All in One SEO

### 4.1 llms.txt

AIOSEO legt auf der Live-Seite eine **eigene Datei** `llms.txt` im Hauptverzeichnis an. Der Webserver liefert
diese Datei direkt aus. Die ausführlichere Fassung des Themes (Adresse, Öffnungszeiten, Einzugsgebiet,
Themen-Gruppen, Verweis auf den Volltext unter `/llms-full.txt`) kommt dadurch nie zum Zug. Das Dashboard
zeigt dazu ab 2.44.0 einen Hinweis.

Empfehlung: in den AIOSEO-Einstellungen die Erzeugung der llms.txt ausschalten und danach
`https://www.meit.at/llms.txt` öffnen. Steht dort noch „Generated by All in One SEO“, die Datei im
Dateimanager des Webhostings löschen (vorher herunterladen). `/llms-full.txt` liefert das Theme schon jetzt,
dort liegt keine Datei.

### 4.2 robots.txt

Das Theme schreibt die Regeln für KI-Suchdienste ab 2.44.0 als **eine Gruppe je Dienst**. AIOSEO setzt die
robots.txt auf der Live-Seite neu zusammen, und manche Auswerter ordnen Regeln unter mehreren
„User-agent“-Zeilen nur der letzten zu. Nach dem Livegang `https://www.meit.at/robots.txt` öffnen: Für
GPTBot, ClaudeBot, PerplexityBot usw. muss je ein eigener Block mit `Allow: /` stehen. Ist der Schalter „KI-Training
untersagen“ im Customizer an, stehen GPTBot, ClaudeBot, Google-Extended, Applebot-Extended, CCBot,
meta-externalagent und Bytespider stattdessen je mit `Disallow: /` da. Fehlen die Blöcke, hat AIOSEO sie
verworfen: dann im Robots.txt-Editor von AIOSEO eintragen.

### 4.3 Strukturierte Daten

- Das Theme übernimmt die Firmendaten in den Daten von AIOSEO: Die AIOSEO-„Organization“ und die Person
  „Michael Esterbauer“ werden durch die vollständigen Theme-Angaben ersetzt (Adresse, Öffnungszeiten,
  Einzugsgebiet, UID, LinkedIn, Facebook), alle Verweise zeigen auf diese. Es gibt pro Seite genau ein
  Unternehmen.
- Auf der Live-Seite steht zusätzlich ein **handgeschriebener Block** „ProfessionalService“ mit der Kennung
  `#localbusiness` (direkt nach dem Shortlink im Quelltext). Woher er kommt, ist von außen nicht zu sehen
  (Colibri-Einstellung, Code-Snippet-Plugin oder eine Kopfzeilen-Einstellung). Kommt er nach dem Wechsel noch, wäre das
  Unternehmen doppelt beschrieben. Dann die Quelle suchen und den Block entfernen. Alle Angaben daraus stehen
  schon im Theme.
- Empfehlung: in AIOSEO bei den Angaben zur Organisation (Knowledge Graph) als Name **„ME-IT“** eintragen
  (derzeit „ME-IT Hallein | Salzburg“). So heißt die Firma überall gleich. Das Theme ersetzt den AIOSEO-Eintrag
  zwar ohnehin, aber AIOSEO nutzt den Namen auch an anderen Stellen.

---

## 5. Datenschutzerklärung: ein Satz zur Karte

Die Datenschutz-Vorlage des Themes passt den Satz zu Google Maps an, wenn RCB aktiv ist. Bestehende Seiten
ändern sich aber nicht von selbst. Auf der Seite Datenschutz im Absatz **Google Maps** den Satz
„Wählen Sie ‚Karten künftig automatisch laden‘ …“ ersetzen durch:

> Erlauben Sie Google Maps in den Cookie-Einstellungen, werden Karten künftig gleich geladen; dort können Sie
> diese Einwilligung auch jederzeit widerrufen.

---

## 6. Nach dem Livegang prüfen

1. **Einstellungen → Lesen**: „Suchmaschinen davon abhalten, diese Website zu indexieren“ darf **nicht**
   angehakt sein (auf Staging war es an).
2. `https://www.meit.at/robots.txt` und `https://www.meit.at/llms.txt` öffnen (siehe 4.1 und 4.2).
3. **Rich Results Test** von Google mit Startseite, `/it-fuer-ordinationen/` und einem Ratgeber-Artikel:
   ein Unternehmen, FAQ und Brotkrumen ohne Fehler.
4. **Tag Assistant**: einmal ohne Zustimmung (keine Google-Cookies), einmal mit Zustimmung (Ereignisse wie in 2.1).
5. Seite mit Karte (`/contact/`): ohne Zustimmung lädt die Karte erst nach Klick, mit Zustimmung zu Google Maps sofort.
6. In der **Google Search Console** die Sitemap `https://www.meit.at/sitemap.xml` (von AIOSEO) neu einreichen.
