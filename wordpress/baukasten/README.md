# Baukasten – WordPress-Theme für Kundenseiten

Ein Block-Theme für Websites kleiner Betriebe (Reinigung, Handwerk, Dienstleistung).
Es ersetzt Colibri WP: Gebaut wird mit dem normalen WordPress-Editor (Gutenberg),
dazu kommen eigene Blöcke, fertige Muster und drei Stilvarianten.

- WordPress 6.6 oder neuer (getestet bis 7.2), PHP 7.4 oder neuer
- kein Seitenbaukasten-Plugin, kein jQuery, kein Build-Schritt
- keine Anfragen an fremde Server (keine Google Fonts, keine CDNs, kein Emoji-Skript)
- Formular speichert keine Daten, es schickt nur eine E-Mail


## Installation

1. Den Ordner `baukasten` als ZIP packen (den Ordner `werkzeuge` kann man weglassen)
   und unter **Design › Themes › Theme hinzufügen › Theme hochladen** installieren.
   Oder den Ordner per FTP nach `wp-content/themes/` kopieren.
2. Theme aktivieren.
3. **Design › Baukasten** öffnen und die Firmendaten eintragen: Firmenname, Telefon,
   E-Mail, Adresse, Öffnungszeiten, Empfänger für das Formular, optional der Link
   zu den Google-Bewertungen. Diese Daten erscheinen automatisch im Kopf, in der
   Fußzeile, im Kontakt-Block, im Anruf-Knopf und in den Google-Daten (Schema.org).
4. Seiten anlegen: neue Seite → Muster-Auswahl → Kategorie **Baukasten – Seiten**
   (zum Beispiel „Seite: Startseite“). Für Seiten aus Mustern die Vorlage
   **Seite ohne Titel** wählen, weil das Muster den Titel schon enthält.
5. **Einstellungen › Lesen**: „Eine statische Seite“ und die Startseite auswählen.
6. Menü anlegen: **Design › Editor › Navigation**.
7. Impressum und Datenschutz ausfüllen (das Impressum-Muster ist nur ein Gerüst).

Öffnungszeiten am besten so eintragen, eine Zeile pro Eintrag:

```
Mo–Fr 07:00–17:00
Sa 08:00–12:00
Sonn- und Feiertage geschlossen
```

Zeilen, die das Theme versteht, gehen auch als `openingHours` an Google.
Zeilen wie „geschlossen“ oder „nach Vereinbarung“ werden nur angezeigt.


## Blöcke

Alle Blöcke stehen im Editor in der Kategorie **Baukasten**.

| Block | Was er macht |
| --- | --- |
| Held | Großes Startbild mit schrägem Farbband, Überschrift, Text und zwei Knöpfen. Der zweite Knopf ist auf Wunsch ein Anruf-Knopf mit der Nummer aus den Firmendaten. Bild wird sofort geladen (kein Lazy Loading). |
| Leistungen | Raster mit 2–4 Spalten für Leistungskarten. |
| Leistung | Eine Karte: Bild, Titel, kurzer Text, „Mehr erfahren“-Link. Die ganze Karte ist klickbar. Nur innerhalb von „Leistungen“. |
| Zahlen | 2–4 Kennzahlen („15+ Jahre Erfahrung“) auf farbigem Band. |
| Ablauf | 2–6 nummerierte Schritte mit Verbindungslinie. |
| Fragen | Aufklappbare Fragen und Antworten. Auf Wunsch entsteht daraus FAQ-Schema für Google – nur aus den Fragen, die wirklich auf der Seite stehen. |
| Aufruf | Abschluss-Band mit Hintergrundbild, Knopf und Telefon/Öffnungszeiten. |
| Bild und Text | Foto neben frei bearbeitbarem Inhalt, Bild links oder rechts. |
| Kontaktdaten | Zeigt die Firmendaten an. Vier Ansichten: Box, Leiste (Kopfzeile), Fußzeile, Copyright. |
| Kontaktformular | Name, E-Mail, Telefon, Auswahl, Nachricht, Einwilligung. Prüft alles am Server, Schutz gegen Spam (Nonce, verstecktes Feld, Zeitsperre, Begrenzung pro IP), schickt eine E-Mail mit „Antworten an“ den Absender. Speichert nichts. |
| Anruf-Knopf | Runder Telefon-Knopf unten rechts, erscheint nach etwas Scrollen (nur CSS). Am Handy eine Leiste „Anrufen / Anfragen“ am unteren Rand. Steht schon im Fußbereich. |


## Muster

**Baukasten** (Abschnitte): Held – Startbild mit Farbband · Leistungen – drei Karten ·
Zahlen und Fakten · Drei Vorteile · Bild und Text – Über uns · Ablauf in drei Schritten ·
Häufige Fragen · Aufruf mit Hintergrundbild · Kontaktdaten und Formular

**Baukasten – Seiten** (ganze Seiten): Startseite · Leistung · Über uns · Kontakt ·
Impressum (Gerüst)

Nicht im Einfügen-Menü, aber von den Vorlagen benutzt: Kopfbereich, Fußbereich,
Seite nicht gefunden (404), Keine Treffer, Suchfeld, Titel der Beitragsübersicht.

Die Bilder in den Mustern sind schlichte Platzhalter (`assets/bilder/`). Vor dem
Livegang durch echte Fotos ersetzen und einen Alternativtext eintragen.


## Neue Kundenvariante anlegen

Die Farben, Schriften und Rundungen stehen in `theme.json`. Eine Variante
überschreibt nur, was anders sein soll.

1. Eine vorhandene Datei in `styles/` kopieren, z. B. `styles/frisch.json` →
   `styles/kunde-huber.json`.
2. `"title"` ändern, z. B. `"Huber"`.
3. Farben anpassen. **Die Slugs nicht ändern** (`base`, `base-2`, `linie`,
   `contrast`, `contrast-2`, `primary`, `primary-2`, `accent`) – alle Blöcke
   verwenden genau diese Namen.
4. Kontrast prüfen: `node werkzeuge/pruefen.mjs` (zeigt für jede Variante, ob
   Text und Knöpfe die Stufe AA erreichen).
5. Im Website-Editor (**Design › Editor › Stile**) die neue Variante auswählen.

Faustregeln: `primary` muss auf Weiß gut lesbar sein (Knöpfe, Links), `accent`
ist hell und trägt dunkle Schrift (`contrast`).

### Eigene Schrift einbinden (selbst gehostet)

Das Theme nutzt Systemschriften und liefert **keine** Schriftdateien mit.
Für eine Hausschrift mit passender Lizenz die `.woff2`-Dateien nach
`assets/fonts/` legen und in `theme.json` (oder in der Variante) unter
`settings.typography.fontFamilies` eintragen:

```json
{
	"name": "Hausschrift",
	"slug": "sans",
	"fontFamily": "\"Hausschrift\", system-ui, sans-serif",
	"fontFace": [
		{
			"fontFamily": "Hausschrift",
			"fontWeight": "400 700",
			"fontStyle": "normal",
			"fontDisplay": "swap",
			"src": [ "file:./assets/fonts/hausschrift-variabel.woff2" ]
		}
	]
}
```

Bleibt der Slug `sans`, übernehmen alle Texte die neue Schrift. Keine Schriften
von Google-Servern einbinden (Datenschutz).


## Umstieg von Colibri WP (von Hand)

Colibri-Inhalte werden **nicht automatisch umgewandelt**. Colibri speichert seine
Abschnitte in eigenen Blöcken und Einstellungen, die ohne Colibri nicht mehr
angezeigt werden. Die Seiten werden darum mit den Mustern neu aufgebaut.
So geht es am sichersten:

1. **Sichern**: vollständige Sicherung von Dateien und Datenbank.
2. **Bestand aufnehmen**: jede Seite der alten Website als Bildschirmfoto sichern,
   Texte in ein Dokument kopieren, Bilder sind bereits in der Mediathek.
3. **Testumgebung**: am besten zuerst auf einer Kopie (Staging) arbeiten.
4. Baukasten installieren und aktivieren, **Design › Baukasten** ausfüllen.
5. Für jede Seite eine **neue Seite** mit dem passenden Seiten-Muster anlegen,
   Texte und Bilder aus der alten Seite übernehmen. Die alte Seite als Entwurf
   behalten, bis alles passt.
6. **Adressen (Slugs) gleich lassen**, damit Links und Google-Einträge weiter
   funktionieren. Die alte Seite dafür vorher umbenennen, z. B. `kontakt-alt`.
7. Menü neu anlegen (**Design › Editor › Navigation**).
8. Kontaktformular testen (eine echte Anfrage schicken). Ein altes
   Formular-Plugin kann danach weg.
9. Colibri-Plugin deaktivieren, alle Seiten durchklicken, dann löschen.
10. Cache leeren (Plugin, Server, CDN).


## Gut zu wissen

- **Seiten-Cache**: Das Formular enthält eine Nonce. Seiten mit Formular sollten
  nicht länger als 12 Stunden im Cache liegen (oder vom Cache ausgenommen sein).
- **FAQ bei Google**: Das FAQ-Schema ist korrekt, Google zeigt FAQ-Ergebnisse aber
  nur noch für wenige Websites an. Im Block „Fragen“ abschaltbar.
- **E-Mail-Versand**: Damit Anfragen zuverlässig ankommen, ein SMTP-Plugin mit
  dem Postfach der Firma einrichten.
- **Begrenzung**: höchstens 5 Anfragen pro Stunde und IP-Adresse. Die IP wird nur
  als Prüfsumme kurz zwischengespeichert, nicht im Klartext.
- **Für Entwickler** – Filter: `baukasten_localbusiness_daten`,
  `baukasten_formular_mail`, `baukasten_formular_limit`,
  `baukasten_formular_zeitfenster`, `baukasten_formular_ip`,
  `baukasten_emojis_abschalten`.
- **Übersetzung**: Textdomain `baukasten`, Vorlage in `languages/baukasten.pot`.
- **Prüfen**: `node werkzeuge/pruefen.mjs` prüft JSON, Blöcke, Muster-Köpfe,
  Farbkontraste und ob alle Animationen bei „Bewegung reduzieren“ aus sind.


## Lizenz

GPL-2.0-or-later. Code, CSS, Symbole und Platzhalterbilder sind eigene Arbeit.
