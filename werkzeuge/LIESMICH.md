# Die eigenen Werkzeuge in der Cleanos App

| Ordner | Werkzeug | Fassung | Ansicht in der App | Rolle (Modul) |
|---|---|---|---|---|
| `wasserzaehler/` | Wasserzähler-Ablesung | 1.17 | `#wasserzaehler` | `zaehler` |
| `objektkontrolle/` | Objektkontrolle (Prüfprotokoll, Schnellversion) | 2.12 | `#objektkontrolle` | `kontrolle` |
| `objektdoku/` | Objektdokumentation (Leistungsverzeichnis) | 2.3 | `#objektdoku` | `objektmappe` |
| `mattenwechsel/` | Mattenwechsel | 2.5 | `#matten` | `matten` |

Jede `index.html` ist **genau die Datei aus dem Webspace-Paket** des Werkzeugs, unverändert.

## Wasserzähler-Ablesung 1.17 – keine falschen Alarme (Stand 16.12.2026)

Die Prüfung von 1.16 hat Fälle gefunden, in denen die Leiste rot blieb oder das Büro einen Alarm bekam, obwohl nichts verloren war:

- **Leere Listen:** Eine neu angelegte Liste ohne Ort und ohne Zählstelle wird nicht mehr gespeichert und zählt nicht als „wartet“ (vorher: rote Leiste „Nur auf diesem Handy“, sobald es Reviere gab). Die Leiste sagt „Neue Liste – noch nichts erfasst“.
- **Fotos eines anderen Geräts:** Fotos, deren Bild nur auf einem anderen Handy liegt, zählen hier nicht mehr als „wartet“ – nur jenes Gerät kann sie ablegen.
- **Revier fehlt bei einer anderen Liste:** Die Leiste nennt das als Grund („bei 1 Liste fehlt das Revier – Liste öffnen und Revier wählen“) statt „bitte Netz prüfen“.
- **Gerätemeldung nur mit gesichertem Stand:** Während gespeichert oder abgelegt wird, meldet das Gerät später. Was wartet, meldet es erst, wenn es schon 10 Minuten wartet (bei einem Fehler wie fehlendem Schreibrecht sofort). Fehlt der Name der angemeldeten Person (Start ohne Netz), wird er vor der Meldung nachgeladen.
- **Fehler bleiben bei ihrer Liste:** Ein gelungenes Speichern der offenen Liste löscht nicht mehr den Schreibrecht-Fehler einer anderen Liste; den löscht erst ein vollständiges Nachreichen.
- **Beim Verlassen:** Läuft gerade ein Nachreichen, kommt die letzte Eingabe danach noch einmal dran, dann gleich die Gerätemeldung.

In der App („Wasserzähler prüfen“ → „Geräte der Ableser“): Zeiten in Wiener Zeit; ein Alarm ohne Fehler nur, wenn das Gerät selbst schon 10 Minuten gewartet hatte, als es meldete; je Gerät „Erledigt“ (z. B. Handy neu eingerichtet) – meldet es später wieder etwas, erscheint es erneut.

Geändert ist nur `wasserzaehler/index.html`. Dieselbe Datei gehört auch auf wasserzaehler.cleanos.at. Test: `pruefung/wasserzaehler_ablage_app.mjs`.

## Wasserzähler-Ablesung 1.16 – nichts bleibt mehr still auf dem Handy (Stand 15.12.2026)

Die Stände gingen schon bisher von selbst nach SharePoint (nicht erst mit „Abschließen“). Liegen blieb aber, was nicht hochgeladen werden konnte, ohne dass es jemand merkte: Hallein Q3 2026 lag wochenlang nur am Handy des Ablesers, weil das Schreibrecht fehlte. 1.16 schließt diese Lücken:

- **Schneller:** 1,5 statt 4 Sekunden nach einer Eingabe geht die Liste nach SharePoint.
- **Beim Verlassen sofort:** Handy gesperrt, andere App, Tab gewechselt oder geschlossen: Die App speichert und lädt sofort hoch, statt bis zum nächsten Öffnen zu warten.
- **Rote Leiste mit Grund:** Liegt trotz Netz länger als 10 Minuten etwas nicht in SharePoint, wird die Leiste oben rot und sagt seit wann und warum: „keine Schreibrechte in SharePoint (Access denied). Bitte das Büro anrufen – bis dahin bleibt alles auf diesem Handy, nichts löschen.“, „Anmeldung abgelaufen“ oder der Fehlertext. Bisher wurde ein 403 beim Abgleich nur in die Entwicklerkonsole geschrieben.
- **Revier fehlt:** Die Leiste ist rot („Nur auf diesem Handy“) mit Knopf „Revier wählen“ statt eines gelben Hinweises.
- **Gerätemeldung ans Büro:** Jedes Gerät legt seinen Stand unter `Wasserzähler - Ablesung/Stammdaten/Geraete/<Gerät>.json` ab: wer, Fassung, Handy oder PC, in der App oder eigenständig, was wartet (Listen, Fotos, PDFs), seit wann, letzter Fehler. Unverändert höchstens alle 6 Stunden; ohne Schreibrecht auf den Ordner bleibt es still. Die Cleanos App zeigt das unter „Wasserzähler prüfen“ → „Geräte der Ableser“, und der Wächter meldet Geräte, auf denen seit mehr als 2 Stunden (bei fehlendem Schreibrecht sofort) etwas hängt, in „Zu erledigen“.

Geändert ist nur `wasserzaehler/index.html`. Dieselbe Datei gehört auch auf wasserzaehler.cleanos.at, damit beide Stellen dieselbe Fassung haben (sonst schreiben zwei Fassungen in dieselben Listen). Damit die Gerätemeldung ankommt, brauchen die Ableser Schreibrecht auf `Wasserzähler - Ablesung/Stammdaten/Geraete` (bzw. den Ordner `Stammdaten`). Test: `pruefung/wasserzaehler_ablage_app.mjs`.

## Objektkontrolle 2.12 – Vorlagen (Stand 11.11.2026)

Jede Kontrolle hat jetzt eine **Vorlage** (Kapitel und Prüfpunkte), wählbar oben bei „Objekt und Kontrolle“:

- **Stiegenhaus / Wohnhausanlage** – der bisherige Katalog (9 Kapitel, 39 Prüfpunkte). Kontrollen von vor 2.12 gelten als diese Vorlage.
- **Büroreinigung** – neu: Eingangsbereich, Arbeitsplätze und Büroräume, Besprechungsräume, Sanitärräume, Teeküche, Gänge/Stiegen/Lift, Glas und Türen, Abfall, Ordnung und Sicherheit (9 Kapitel, 37 Prüfpunkte).
- **Eigene Vorlagen** über „Vorlagen …“: anlegen (auch als Kopie einer vorhandenen), Kapitel mit Titel und Prüfpunkten (ein Punkt pro Zeile), Reihenfolge, löschen. Sie liegen für alle in SharePoint unter `Objektpruefprotokolle/Stammdaten/Kontrollvorlagen.json` (neben `Kunden.json`, für alle Reviere gemeinsam; zum Speichern braucht es das Schreibrecht auf diesen Ordner, sonst bleibt die Vorlage auf dem Gerät und das Werkzeug sagt es).

Jede Kontrolle speichert eine **Momentaufnahme ihrer Vorlage** (`vorlage: { id, name, stand, sektionen }`): Wird eine Vorlage später geändert, bleiben Berichte, PDF und Mängelliste alter Kontrollen gleich; die Kontrolle zeigt dann „ältere Fassung“. Eine neue Kontrolle nimmt die zuletzt gewählte Vorlage, für ein Objekt mit früherer Kontrolle dessen Vorlage (neueste Fassung), außer man hat bewusst eine andere gewählt. Vorlage wechseln geht jederzeit; ist schon etwas bewertet, fragt das Werkzeug vorher (die Bewertungen passen nicht zur anderen Vorlage). „Nicht vorhanden“ und offene Punkte aus früheren Kontrollen werden nur bei gleicher Vorlage und gleichem Prüfpunkt übernommen. Das PDF nennt die Vorlage.

Geändert ist nur `objektkontrolle/index.html` (= `Objektpruefprotokoll-Schnell.html`, auch im Ordner `Webspace`); sie liegt im Paket `Werkzeuge-Quellen_2026-11-11.zip`. Tests: `.pruefung/kontrolle_vorlagen_app.mjs`, `.pruefung/kontrolle_revier_app.mjs` (h).

## Objektdoku 2.3 (Stand 10.11.2026)

Behebt zehn Fehler, die die Prüfung aller Funktionen in der App (`.pruefung/objektdoku_funktionen_app.mjs`) gefunden hat:

- **Ansprechpartner:** Objektleitung und Vertretung aus dem Reiter „Objekt“ kommen nicht mehr beim ersten Neuladen (oder Abgleich auf einem anderen Gerät) ein zweites Mal in die Liste; nachgezogen wird nur noch echter Altbestand ohne Liste.
- **Abgleich:** „geändert“ steht nur noch bei einer echten Änderung neu. Bisher galt jede Akte nach dem Ablegen als „hier geändert“, und die Änderung eines Kollegen kam nie an („an zwei Stellen geändert“). Das Ablegen allein hält auch keine leere Fassung mehr fest.
- **Zweites Gerät:** Bilder, die nur als Verweis da sind, lädt das Werkzeug beim Öffnen, nach dem Abgleich und vor dem Blatt aus SharePoint nach. Bisher fehlten dort die Bilder zum Zugang und im Blatt der ganze Ablauf am Objekt.
- **Löschen:** „Dieses Objekt löschen“ löscht wirklich; bisher war das Objekt sofort wieder da.
- **Sprachen:** Nachgetragene Übersetzungen liegen jetzt für alle in SharePoint (`Objektdoku/Stammdaten/Woerter.json`), nicht nur am Gerät. Das Blatt in Englisch oder Rumänisch trägt auch den übersetzten Titel (z. B. „Site Sheet“, Dateiname `Site-Sheet_…_en.pdf`).
- **Versand:** Bei der Kundenfassung sagen Betreff und Mailtext „Leistungsverzeichnis“.
- **Hilfe:** Der Knopf „Schließen“ schließt die Hilfe (am Handy ohne Esc blieb sie offen).
- **Handy:** Breite Listen (Bestand, Turnus, Versand) scrollen in sich statt die ganze Seite.

Die geänderten Bauteile (`01-stil.css`, `03-katalog.js`, `04-speicher.js`, `09-blatt.js`, `10-graph.js`, `11-versand.js`, `12-verlauf.js`, `16-sprachen.js`, `99-start.js`) liegen im Paket `Werkzeuge-Quellen_2026-11-10b.zip`; bitte in den eigenen Werkzeug-Ordner übernehmen, dann baut `node bau.js` die Fassung 2.3.

## Datum des Tages (Stand 10.11.2026)

Wasserzähler 1.15, Objektkontrolle 2.11 und Mattenwechsel 2.5 nehmen für „heute“ den Kalendertag am Gerät. Bisher war es der Tag in UTC: zwischen Mitternacht und 1 Uhr (im Sommer 2 Uhr) war es damit noch gestern – eine Kontrolle oder Ablesung landete im Ordner des Vortags, in der Silvesternacht im alten Quartal. Der Wasserzähler zeigt Zeitstempel kurz nach Mitternacht jetzt auch mit dem richtigen Tag. Sonst ändert sich nichts. Die geänderten Einzeldateien liegen im Paket `Werkzeuge-Quellen_2026-11-10.zip`; bitte in die eigenen Werkzeug-Ordner übernehmen (in `bauteile/` ist es je die Funktion `heute()`).

## Ablage je Revier (Stand 06.11.2026)

Wasserzähler 1.14, Objektkontrolle 2.10 und Objektdoku 2.2 legen ihre Daten je Revier in einem eigenen Unterordner ab, damit Leute vor Ort nur ihre Objekte sehen. Die Rechte vergibt SharePoint je Revier-Ordner (eine Gruppe je Revier).

| Werkzeug | Ablage je Revier |
|---|---|
| Wasserzähler | `Wasserzähler - Ablesung/Revier <Name>/[EBG/]<Ort>/…` |
| Objektkontrolle | `Objektpruefprotokolle/Objekte/Revier <Name>/<Objekt>/<Datum_Q>/…`, Objektliste des Reviers `…/Revier <Name>/Stammdaten/Objekte.json` |
| Objektdoku | `Objektdoku/Revier <Name>/<Objekt>/…` |

- **Name des Ordners:** `Revier ` und der bereinigte Name, in allen drei Werkzeugen und in der App gleich (Sonderzeichen weg, Leerzeichen zu Bindestrich: „Salzburg Stadt“ → `Revier Salzburg-Stadt`; `src/core/reviere.js`, `revierName`).
- **Lesen:** Ein Ordner `Revier …` direkt im Grundordner ist ein Revier; seine Daten bekommen dieses Revier (der Ordner gilt). Ordner ohne Rechte (anderes Revier) werden übersprungen, der Abgleich läuft weiter. Alte Daten ohne Revier bleiben am alten Ort lesbar und werden dort gespeichert.
- **Neu anlegen:** Gibt es Reviere zur Auswahl (von der App über die Brücke, `CLEANOS_APP.reviere`, oder aus den sichtbaren Revier-Ordnern), braucht ein neuer Eintrag ein Revier: bei nur einem ist es vorgewählt, sonst „Revier wählen …“. Bis dahin bleibt er auf dem Gerät („Bitte zuerst das Revier wählen – erst dann wird in SharePoint gespeichert.“). Nach dem ersten Ablegen ist das Revier fest; verschoben wird zentral in der App (**Verwaltung → Berechtigungen → Alte Werkzeug-Ordner in Reviere verschieben**).
- **Objektdoku 2.2 behebt zwei Fehler:** Bei Konten, die nur einzelne Ordner freigegeben haben, findet sie die Bibliothek jetzt über die Ordner-Adresse (`/shares`) statt im Zweifel die erste Bibliothek der Website zu nehmen. Und `Objektdoku/Stammdaten/Vorlagen.json` wird nicht mehr bei jedem Abgleich als leeres Objekt eingelesen.
- **Bleibt gemeinsam:** Kundenstamm (`Stammdaten/Kunden.json`, `Objektpruefprotokolle/Stammdaten/Kunden.json`) und die bisherige Gesamt-Objektliste der Objektkontrolle (nach dem Umzug nur noch Objekte ohne Revier). Der Mattenwechsel wird nicht getrennt.
- **Randfall:** Ein Protokoll der Objektkontrolle, das vor der Umstellung offline abgeschlossen und nie hochgeladen wurde, geht wie bisher an den alten Ort; ohne Recht dort meldet das Werkzeug „Nicht alles ist in SharePoint gelandet“ – dann vom Büro ablegen lassen.

Die geänderten Quellen liegen im Paket `Werkzeuge-Quellen_2026-11-06.zip` (Objektdoku: geänderte `bauteile/`, Wasserzähler und Objektkontrolle: die Einzeldatei). Bitte in die eigenen Werkzeug-Ordner übernehmen.

## Abschließen: alles nach SharePoint, auch ohne Netz (Stand 28.10.2026)

Seit diesen Fassungen legt „Abschließen“ in jedem Werkzeug automatisch alles in SharePoint ab, samt PDF. Geht das gerade nicht (kein Netz, Anmeldung abgelaufen), merkt sich das Gerät die offenen Schritte und holt sie von selbst nach (wieder Netz, nächster Start, Werkzeug wieder im Vordergrund).

- **Wasserzähler 1.13:** Das PDF des Quartals wird nachgeholt; bisher nur Liste und Fotos, und die Statusleiste zeigte fälschlich „Alles in SharePoint“.
- **Objektkontrolle 2.9:** Die Ablage der Fotos (einzelne Bilddateien) war seit 2.7 verloren gegangen. Jeder Abschluss meldete „Nicht alles ist in SharePoint gelandet“. Sie ist wieder da, und ohne Netz geht nichts mehr verloren.
- **Objektdoku 2.1:** Neuer Knopf „Abschließen“ unten in der Leiste: Fassung festhalten, Blatt setzen, Akte, Fotos und Blatt ablegen. Ohne Netz wartet das fertige Blatt im Gerät.
- **Mattenwechsel 2.4:** Holt Offenes jetzt auch nach, wenn das Netz wiederkommt, während das Werkzeug offen ist (bisher erst beim nächsten Abgleich), und lädt nichts doppelt hoch.

Die geänderten Quellen (`bauteile/` bzw. die Einzeldatei) liegen im Paket `Werkzeuge-Quellen_2026-10-28.zip`. Bitte in die eigenen Werkzeug-Ordner übernehmen, sonst baut der nächste `node bau.js` die alte Fassung. `npm test` prüft, dass keine ältere Fassung ohne diese Ablage in die App kommt. Gepflegt und gebaut werden die Werkzeuge wie bisher aus ihren eigenen Quellen (`bau.js`, `bauteile/` usw.). Hier liegt nur das fertige Ergebnis. Kundendaten (Kunden.json, Standortlisten, Import-JSON) gehören nicht hierher: Die Werkzeuge lesen sie aus SharePoint.

## Neue Fassung einspielen

1. Das Werkzeug wie gewohnt bauen und prüfen (z. B. `node bau.js`, `node webspace-pruefen.js`).
2. Die fertige HTML-Datei nach `werkzeuge/<ordner>/index.html` kopieren (Wasserzähler: `Wasserablesung.html`, Objektkontrolle: `Objektpruefprotokoll-Schnell.html`, Mattenwechsel: `Mattenwechsel.html`).
3. `npm test && npm run build`, dann den Inhalt von `dist/` per FTP auf den Webspace laden (samt `.htaccess`, siehe `docs/EINRICHTUNG.md`, Schritt 4).

`npm run build` prüft jede Datei. Passt eine neue Fassung nicht mehr zur Anmeldebrücke (siehe unten), bricht der Bau mit einer Meldung ab, statt ein Werkzeug auszuliefern, das in der App stumm bleibt.

## Anmeldung: eine für alles (`bruecke.js`)

Auf dem Webspace meldet sich jedes Werkzeug selbst bei Microsoft an (PKCE, eigene App-Registrierung). Im Rahmen der App geht das nicht: Microsoft lässt seine Anmeldeseite nicht einbetten. Deshalb setzt der Bau `werkzeuge/bruecke.js` als erstes Skript ein (nur in `dist/`, die Datei hier bleibt unverändert):

- Die Werkzeuge merken sich ihre Anmeldung unter `cleanos.<werkzeug>.graph.tok` und tauschen sie beim Token-Endpunkt von Microsoft (`…/oauth2/v2.0/token`) gegen ein Zugriffstoken.
- Läuft ein Werkzeug in der App, beantwortet die Brücke genau diese zwei Stellen: Das Werkzeug gilt als angemeldet, und das Zugriffstoken kommt von der Anmeldung der App (MSAL, `window.werkzeugBruecke.token`). Gespeichert wird dabei nichts.
- Alles andere macht das Werkzeug selbst wie immer: SharePoint, Fotos, PDF, Versand, offline.
- „Anmelden“ im Werkzeug führt zur Anmeldung der App (ganze Seite), nicht in den Rahmen.
- „Gerät sperren (Konto vergessen)“ im Mattenwechsel ruft `localStorage.clear()` und `sessionStorage.clear()` auf. Im Rahmen teilt das Werkzeug den Speicher mit der App (gleicher Ursprung); das löschte die Anmeldung der App (MSAL), ihre Einstellungen und die der anderen Werkzeuge. Die Brücke lässt `clear()` deshalb nur die eigenen Schlüssel des Werkzeugs entfernen (`cleanos.<name>` und `cleanos.<name>.…` für jeden Namen, unter dem das Werkzeug in diesem Fenster gelesen, geschrieben oder gelöscht hat; Mattenwechsel: `cleanos.matten.…`). Anmeldung und Einstellungen der App, die Schlüssel der anderen Werkzeuge und die Anmeldung über die App bleiben. Von den vier Werkzeugen ruft nur der Mattenwechsel (2.4) `clear()` auf; die Brücke gilt aber für alle.
- Allein geöffnet (Knopf „Eigenes Fenster“ oder direkt `app.cleanos.at/werkzeuge/<ordner>/`) tut die Brücke nichts: Das Werkzeug meldet sich wie auf dem Webspace selbst an. Dafür braucht seine App-Registrierung die Umleitungsadresse `https://app.cleanos.at/werkzeuge/<ordner>/`.

Die Rechte für die Werkzeuge kommen damit aus der Registrierung der Cleanos App: **User.Read, Sites.ReadWrite.All, Mail.Send**; für den Termin der Nachkontrolle **Calendars.ReadWrite**; für die Routen im Mattenwechsel **Azure Maps / user_impersonation**. Fehlt die Zustimmung zu Mail.Send oder zum Kalender, laufen die Werkzeuge ohne Direktversand bzw. Termin weiter. Fehlt die Anmeldung ganz (z. B. abgelaufen), arbeiten sie am Gerät weiter, und die App zeigt „Neu anmelden“.

## Farben: wie die App

Die Werkzeuge verwenden fast die Cleanos-Farben, aber leicht andere Töne als die App. Der Bau stellt in der Kopie in `dist/` (und im Entwicklungs-Server) die Farbwerte auf die der App um (`themes/cleanos.css`, nach www.cleanos.at). Das gilt überall in der Datei, also für Oberfläche, Bericht und PDF:

| im Werkzeug | in der App |
|---|---|
| Blau `#0F70B7`, Blau dunkel `#0B5A94` | Cleanos-Blau `#0C6CB4`, `#0A5A96` |
| Grün `#A1C855`, Grün dunkel `#6D9227`, Hellgrün `#F1F7E3` | Cleanos-Grün `#9CC654`, `#4E7A1E` (auf Weiß gut lesbar), `#EEF6E2` |
| Text `#2B2B2B`, Text leise `#595959` | `#13232F`, `#4B5B67` |

Die Dateien hier bleiben unverändert; eine neue Fassung wird genauso umgefärbt. Die Tabelle steht in `scripts/werkzeuge.js` (`APP_FARBEN`).

## Wer sieht was, wer darf was

- **Sehen** (Seitenleiste): nach Rolle, also nach Microsoft-Gruppe (`src/core/access.js`, Module oben in der Tabelle).
- **Lesen und Schreiben**: wie bisher über die SharePoint-Rechte auf die Ordner der Werkzeuge (`Wasserzähler - Ablesung`, `Objektpruefprotokolle`, `Objektdoku`, `Mattenwechsel`, `Stammdaten`). Vorschlag je Gruppe in der App unter **Stammdaten → Berechtigungen** und in `docs/PLATTFORM.md`.

## Ein weiteres Werkzeug aufnehmen

1. Ordner `werkzeuge/<name>/` mit der `index.html` anlegen.
2. In `scripts/werkzeuge.js` (`WERKZEUGE`) eintragen.
3. In `src/ui/views/tools.js` (`TOOLS`) eintragen: Ansicht, Bezeichnung, Modul. Neues Modul in `src/core/access.js` (`MODULES`, Rollen).
4. Ordner in `src/storage/data-service.js` (`TOOL_FOLDERS`) für die Berechtigungen-Übersicht.
