# Esterbauer Holzbau – Website-Neuentwurf

Entwurf einer neuen Website für esterbauer-haus.com: ruhig, hell und heimelig – viel Weiß mit
Esterbauer-Grün für Akzente und Schaltflächen. Aufbau angelehnt an den Entwurf „esterbauer-v5“,
Texte und Kontaktdaten von der bestehenden Website. Reines HTML/CSS/JavaScript, ohne Build-Schritt und
ohne externe Abhängigkeiten (Schriften liegen lokal – DSGVO-freundlich).

## Ansehen

```bash
cd esterbauer-haus
python3 -m http.server 8000
# dann http://localhost:8000 öffnen
```

Direktes Öffnen von `index.html` funktioniert auch, ein lokaler Server ist aber näher am Live-Betrieb.

## Aufbau der Seite

1. **Einstieg „Zuhause daheim – in Ihrem Haus aus Holz.“** mit Bild-Überblendung (drei Häuser) und
   vier kurzen Fakten (Familienbetrieb, eigene Fertigung, ganz Österreich & Bayern, 369 Projekte)
2. Drei Wege: Privat / Architektur / Projekte · Unsere Haltung · Unsere Häuser · Kundenstimmen
3. Gebaute Architektur · Partnerschaft für Architekten · Projektfolder (Konfigurator) ·
   **Wandaufbau „Schicht für Schicht“** · **Werkstour „So entsteht Ihr Holzhaus“** · Ablauf
4. Räume mit Charakter · Zeitraffer · Holzbau 4.0 · **Karte „Unser Baugebiet“** · Referenzen im Detail
5. Familienbetrieb & Kennzahlen · Geschichte & Zeitstrahl · Familie Esterbauer · Musterhaus · **Musterhaus-Rundgang in Fotos** · Jobs
6. Kontakt „Lernen wir uns kennen.“ mit **Projekt-Check in 4 Schritten** · Fußzeile „Zuhause daheim.“ ·
   mobile Leiste (Anrufen / Beratung)

Bewegung ist bewusst ruhig gehalten (Anregungen von führenden Holzhaus-Herstellern, z. B. Wandaufbau
und Referenz-Slider):

- **Einstieg**: drei Bilder blenden langsam ineinander, mit Fortschrittsbalken und Pause-Knopf.
- **Bilder** öffnen sich beim Hereinscrollen wie ein Vorhang; große Projektbilder gleiten beim Scrollen
  minimal langsamer als die Seite (sanfte Bildtiefe, nur in Browsern, die das nativ können).
- **Häuser im Detail**: „Mehr erfahren“ öffnet zu jedem Haustyp eine Detailansicht mit den Texten der
  bisherigen Unterseiten (gekürzt). Das Bild gleitet dabei aus der Karte ins große Fenster. Dazu kommen
  Galerie, „Auf einen Blick“, „Dieses Haus anfragen“ (füllt den Projekt-Check vor), bei Holzbau Modern
  und Bungalow „Im Projektfolder durchspielen“ und Blättern zum nächsten Haustyp. Direktlinks wie
  `#haus-bungalow` (auch in der Fußzeile) öffnen den Haustyp sofort. Ohne JavaScript klappt der Text
  unter der Karte auf.
- **Werkstour „So entsteht Ihr Holzhaus“**: sechs echte Fotos aus der Halle in Furkern (Holzrahmen,
  Dämmung, Installation, Fenster, Fassade, Lkw). Am Computer bleibt der Abschnitt beim Scrollen stehen
  und die Stationen fahren waagrecht vorbei, mit Zähler „01 / 06“ und Fortschrittslinie; am Ende geht
  es zum Zeitraffer. Am Handy, bei „Bewegung reduzieren“ und ohne JavaScript ist es eine Wischreihe.
- **Musterhaus-Rundgang in Fotos**: neun Blicke ins Musterhaus Eugendorf, daneben der Grundriss
  (Erdgeschoß/Obergeschoß) mit nummerierten Punkten. Klick auf einen Punkt, die Pfeile, die
  Pfeiltasten oder Wischen am Handy wechseln den Raum; das Geschoß schaltet automatisch mit.
- **Wandaufbau**: beim Scrollen fächert sich eine Holzriegelwand in ihre Schichten auf; Dämmung
  (Zellulose, Holzfaser, Schafwolle, Stroh) und Fassade (Holz, Putz, Schindel) sind wählbar.
- **Karte „Unser Baugebiet“**: ganz Österreich (neun Bundesländer) und Bayern. Das Baugebiet färbt
  sich von Moosdorf aus ein, Bögen führen zu den fernen Referenzen (Aichach, Klosterneuburg). Mit
  „Rund um Moosdorf“ zoomt die Karte weich in den Nahbereich mit allen Referenzen; ein Klick auf einen
  Punkt öffnet die Referenz. Grenzen und Flüsse: Natural Earth (gemeinfrei), kleine Seen vereinfacht.
- **Zeitraffer „Baustelle zum Scrollen“**: beim Scrollen wächst der viergeschoßige Holzbau in
  Oberndorf Bild für Bild (48 Einzelbilder in `video/frames/`) – vom Fundament bis zum Dach, mit
  vier Etappen in der Fortschrittsleiste. Der Regler ist auch mit der Tastatur bedienbar; das ganze
  Video startet weiterhin erst auf Klick.
- **Kennzahlen** (1 Woche, 1992, 25, 2006) laufen wie ein Zählwerk ein; die Einleitungstexte bei
  „Haltung“ und „Unternehmen“ färben sich beim Lesen Wort für Wort ein.
- Wer in den Systemeinstellungen „Bewegung reduzieren“ gewählt hat, sieht alles ohne Animation
  (Zeitraffer dann nur über den Regler). Ohne JavaScript bleibt die Seite vollständig lesbar.

## Technik-Check

Gemessen mit Lighthouse 12 (lokaler Server mit gzip-Kompression):

| | Leistung | Barrierefreiheit | Best Practices | SEO |
| --- | --- | --- | --- | --- |
| Handy (gedrosselt) | 89 | 100 | 100 | 63* |
| Desktop | 99 | 100 | 100 | 63* |

\* nur wegen des absichtlichen `noindex` im Entwurf – nach dem Entfernen 100.

- Titelbild in zwei Größen (`-800.webp` fürs Handy), die beiden anderen Einstiegsbilder laden erst
  nach dem Seitenaufbau; Zeitraffer-Standbild und -Einzelbilder laden erst kurz vor dem Abschnitt.
- Kontraste aller Texte mindestens WCAG AA (abgeblendete Schritte über Farbe statt Transparenz).
- Am Server **gzip oder Brotli** und lange Cache-Zeiten für `img/`, `fonts/`, `video/` aktivieren –
  ohne Kompression sinkt der Handy-Wert spürbar.

| Ordner | Inhalt |
| --- | --- |
| `index.html` | gesamte Seite (One-Pager mit Sprungmarken) |
| `css/style.css` | Gestaltung, Farben, Schriften, Breakpoints (1180 / 1000 / 760 / 560 px) |
| `js/main.js` | Kopfzeile mit Dropdowns, Menü, Bild-Überblendung, Konfigurator, Wandaufbau, Ablauf, Zeitraffer zum Scrollen, Karte, Zählwerk, Wort-für-Wort-Text, Referenzen, Stimmen, Zeitstrahl, Projekt-Check |
| `img/` | Bilder als WebP |
| `video/` | gekürzter Zeitraffer der Baustelle Oberndorf, Standbild und `frames/` (48 Einzelbilder zum Scrollen) |
| `fonts/` | Fraunces (weiche Variante, Überschriften) und Figtree (Fließtext), beide SIL Open Font License |

## Offene Punkte vor dem Livegang

- **Projekt-Check**: öffnet derzeit das E-Mail-Programm (`mailto:`) mit allen Angaben. Für echten
  Versand braucht es einen Formular-Endpunkt am Server (inkl. Spam-Schutz).
- **Bildrechte**: die Galeriebilder `img/pf-01` bis `img/pf-15` (u. a. das Titelbild `pf-01`) stammen
  aus dem Entwurf „esterbauer-v5“; einige weitere Bilder stammen von Adobe Stock – Nutzungsrechte prüfen.
  Ebenfalls aus „esterbauer-v5“: Werkstour (`img/werk-*`), Musterhaus-Rundgang und Grundrisse
  (`img/mh-*`) sowie die zusätzlichen Galeriebilder (`haus-blockhaus-teich/-nacht/-winter/-innen`,
  `haus-bungalow-abend`, `haus-individual-2`, `haus-modern-pool`, `ref-seehaus`, `ref-seehaus-2`).
  Bilder, die der v5-Entwurf selbst als Stockfoto kennzeichnet, wurden bewusst nicht übernommen.
- **3D-Rundgang**: Link zeigt auf die bestehende Seite `/3d-rundgang/`. Wenn gewünscht, den
  Matterport-Link direkt einbinden.
- **Datenschutzerklärung**: verlinkt auf die bestehende Seite; Impressum ist im Footer.
- **Konfigurator**: Haustypen und Wohnflächen (`SIZES` in `js/main.js`) mit dem aktuellen Angebot abgleichen.
- **Karte**: Lage der Referenzen ist auf Ortsebene eingetragen (keine Adressen). Neue Referenzen
  brauchen einen Punkt in der Karte und einen Eintrag in der Referenzliste mit gleichem Ortsnamen.
- **Wandaufbau**: schematische Darstellung – Schichten und Materialien mit der Planung abgleichen.
- **Haustypen-Galerien**: Bildauswahl je Haustyp prüfen (Bungalow zeigt neben dem Foto die vier
  Dach-Visualisierungen, Individualhaus Beispiele aus Referenzen). Beim Blockhaus bitte prüfen, ob
  Winter- und Innenbild wirklich ein Esterbauer-Haus zeigen.
- **Musterhaus-Rundgang**: Texte und die Lage der Punkte im Grundriss (`data-x`/`data-y` in
  `index.html`) stammen aus dem v5-Entwurf bzw. sind geschätzt – vor Ort abgleichen.
- **Zeitraffer-Etappen**: die Namen der vier Etappen und ihre Bildgrenzen (`data-from` in `index.html`)
  sind nach dem Video geschätzt – mit dem tatsächlichen Bauablauf abgleichen.
- `noindex` im `<head>` entfernen, sobald die Seite live gehen soll.
