# Esterbauer Holzbau – Website-Neuentwurf

Entwurf einer neuen, modernen Website für esterbauer-haus.com in einer hellen Version, gestalterisch
angelehnt an den Entwurf „esterbauer-v5“. Reines HTML/CSS/JavaScript, ohne Build-Schritt und ohne
externe Abhängigkeiten (Schriften liegen lokal – DSGVO-freundlich).

## Ansehen

```bash
cd esterbauer-haus
python3 -m http.server 8000
# dann http://localhost:8000 öffnen
```

Direktes Öffnen von `index.html` funktioniert auch, ein lokaler Server ist aber näher am Live-Betrieb.

## Aufbau der Seite

1. **Eröffnung „Holz.“** – Schriftzug in Holzoptik; beim Scrollen wird in das „l“ hineingezoomt,
   daraus entsteht das Triptychon Privat / Architektur / Projekte.
2. Unsere Haltung · Portfolio 01 · Partnerschaft (grünes Band) · Unsere Häuser
3. Projektfolder (Konfigurator) · Portfolio 02 · Material & Gestaltung · Ablauf · Zeitraffer
4. Holzbau 4.0 · Portfolio 03 mit Referenzen im Detail · Kundenstimmen
5. Familienbetrieb & Kennzahlen · Geschichte & Zeitstrahl · Geschäftsführung · Musterhaus · Jobs
6. Kontakt mit **Projekt-Check in 4 Schritten** · Fußzeile „Zuhause daheim.“ · mobile Leiste (Anrufen / Hausbau-Check)

| Ordner | Inhalt |
| --- | --- |
| `index.html` | gesamte Seite (One-Pager mit Sprungmarken) |
| `css/style.css` | Gestaltung, Farben, Schriften, Breakpoints (1180 / 1000 / 760 / 560 px) |
| `js/main.js` | Eröffnungsanimation, Header mit Dropdowns, Menü, Konfigurator, Ablauf, Zeitraffer, Referenzen, Stimmen, Zeitstrahl, Projekt-Check |
| `img/` | Bilder als WebP |
| `video/` | gekürzter Zeitraffer der Baustelle Oberndorf |
| `fonts/` | Instrument Serif, Inter Tight, Barlow Condensed (alle SIL Open Font License) |

Texte und Kontaktdaten stammen von der bestehenden Website esterbauer-haus.com.
Bei „Bewegung reduzieren“ im Betriebssystem bzw. ohne JavaScript wird das Triptychon direkt gezeigt.

## Offene Punkte vor dem Livegang

- **Projekt-Check**: öffnet derzeit das E-Mail-Programm (`mailto:`) mit allen Angaben. Für echten
  Versand braucht es einen Formular-Endpunkt am Server (inkl. Spam-Schutz).
- **Bildrechte**: die Galeriebilder `img/pf-01` bis `img/pf-15` und die Holztextur `img/holz-textur.webp`
  stammen aus dem Entwurf „esterbauer-v5“; einige weitere Bilder stammen von Adobe Stock – Nutzungsrechte prüfen.
- **3D-Rundgang**: Link zeigt auf die bestehende Seite `/3d-rundgang/`. Wenn gewünscht, den
  Matterport-Link direkt einbinden.
- **Datenschutzerklärung**: verlinkt auf die bestehende Seite; Impressum ist im Footer.
- **Konfigurator**: Haustypen und Wohnflächen (`SIZES` in `js/main.js`) mit dem aktuellen Angebot abgleichen.
- `noindex` im `<head>` entfernen, sobald die Seite live gehen soll.
