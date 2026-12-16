# Esterbauer Holzbau – Website-Neuentwurf

Entwurf einer neuen Website für esterbauer-haus.com: ruhig, warm und heimelig – Leinen- und Sandtöne,
Holzbraun für Akzente, Moosgrün für Schaltflächen. Aufbau angelehnt an den Entwurf „esterbauer-v5“,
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

1. **Einstieg „Zuhause daheim – in Ihrem Haus aus Holz.“** mit Landschaftsfoto (Bergheim) und vier
   kurzen Fakten (Familienbetrieb, eigene Fertigung, Region, 369 Projekte)
2. Drei Wege: Privat / Architektur / Projekte · Unsere Haltung · Unsere Häuser · Kundenstimmen
3. Gebaute Architektur · Partnerschaft für Architekten · Projektfolder (Konfigurator) · Ablauf
4. Räume mit Charakter · Zeitraffer · Holzbau 4.0 · Referenzen im Detail
5. Familienbetrieb & Kennzahlen · Geschichte & Zeitstrahl · Familie Esterbauer · Musterhaus · Jobs
6. Kontakt „Lernen wir uns kennen.“ mit **Projekt-Check in 4 Schritten** · Fußzeile „Zuhause daheim.“ ·
   mobile Leiste (Anrufen / Beratung)

Bewegung ist bewusst zurückhaltend: Inhalte blenden sanft ein, das Zeitraffer-Video startet erst auf Klick.

| Ordner | Inhalt |
| --- | --- |
| `index.html` | gesamte Seite (One-Pager mit Sprungmarken) |
| `css/style.css` | Gestaltung, Farben, Schriften, Breakpoints (1180 / 1000 / 760 / 560 px) |
| `js/main.js` | Kopfzeile mit Dropdowns, Menü, Konfigurator, Ablauf, Zeitraffer, Referenzen, Stimmen, Zeitstrahl, Projekt-Check |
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
- `noindex` im `<head>` entfernen, sobald die Seite live gehen soll.
