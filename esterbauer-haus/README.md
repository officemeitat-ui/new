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
   **Wandaufbau „Schicht für Schicht“** · Ablauf
4. Räume mit Charakter · Zeitraffer · Holzbau 4.0 · **Karte „Unser Baugebiet“** · Referenzen im Detail
5. Familienbetrieb & Kennzahlen · Geschichte & Zeitstrahl · Familie Esterbauer · Musterhaus · Jobs
6. Kontakt „Lernen wir uns kennen.“ mit **Projekt-Check in 4 Schritten** · Fußzeile „Zuhause daheim.“ ·
   mobile Leiste (Anrufen / Beratung)

Bewegung ist bewusst ruhig gehalten (Anregungen von führenden Holzhaus-Herstellern, z. B. Wandaufbau
und Referenz-Slider):

- **Einstieg**: drei Bilder blenden langsam ineinander, mit Fortschrittsbalken und Pause-Knopf.
- **Bilder** öffnen sich beim Hereinscrollen wie ein Vorhang.
- **Wandaufbau**: beim Scrollen fächert sich eine Holzriegelwand in ihre Schichten auf; Dämmung
  (Zellulose, Holzfaser, Schafwolle, Stroh) und Fassade (Holz, Putz, Schindel) sind wählbar.
- **Karte „Unser Baugebiet“**: ganz Österreich (neun Bundesländer) und Bayern. Das Baugebiet färbt
  sich von Moosdorf aus ein, Bögen führen zu den fernen Referenzen (Aichach, Klosterneuburg). Mit
  „Rund um Moosdorf“ zoomt die Karte weich in den Nahbereich mit allen Referenzen; ein Klick auf einen
  Punkt öffnet die Referenz. Grenzen und Flüsse: Natural Earth (gemeinfrei), kleine Seen vereinfacht.
- Das Zeitraffer-Video startet erst auf Klick. Wer in den Systemeinstellungen „Bewegung reduzieren“
  gewählt hat, sieht alles ohne Animation.

| Ordner | Inhalt |
| --- | --- |
| `index.html` | gesamte Seite (One-Pager mit Sprungmarken) |
| `css/style.css` | Gestaltung, Farben, Schriften, Breakpoints (1180 / 1000 / 760 / 560 px) |
| `js/main.js` | Kopfzeile mit Dropdowns, Menü, Bild-Überblendung, Konfigurator, Wandaufbau, Ablauf, Zeitraffer, Karte, Referenzen, Stimmen, Zeitstrahl, Projekt-Check |
| `img/` | Bilder als WebP |
| `video/` | gekürzter Zeitraffer der Baustelle Oberndorf |
| `fonts/` | Fraunces (weiche Variante, Überschriften) und Figtree (Fließtext), beide SIL Open Font License |

## Offene Punkte vor dem Livegang

- **Projekt-Check**: öffnet derzeit das E-Mail-Programm (`mailto:`) mit allen Angaben. Für echten
  Versand braucht es einen Formular-Endpunkt am Server (inkl. Spam-Schutz).
- **Bildrechte**: die Galeriebilder `img/pf-01` bis `img/pf-15` (u. a. das Titelbild `pf-01`) stammen
  aus dem Entwurf „esterbauer-v5“; einige weitere Bilder stammen von Adobe Stock – Nutzungsrechte prüfen.
- **3D-Rundgang**: Link zeigt auf die bestehende Seite `/3d-rundgang/`. Wenn gewünscht, den
  Matterport-Link direkt einbinden.
- **Datenschutzerklärung**: verlinkt auf die bestehende Seite; Impressum ist im Footer.
- **Konfigurator**: Haustypen und Wohnflächen (`SIZES` in `js/main.js`) mit dem aktuellen Angebot abgleichen.
- **Karte**: Lage der Referenzen ist auf Ortsebene eingetragen (keine Adressen). Neue Referenzen
  brauchen einen Punkt in der Karte und einen Eintrag in der Referenzliste mit gleichem Ortsnamen.
- **Wandaufbau**: schematische Darstellung – Schichten und Materialien mit der Planung abgleichen.
- `noindex` im `<head>` entfernen, sobald die Seite live gehen soll.
