# Esterbauer Holzbau – Website-Neuentwurf

Entwurf einer neuen, modernen Website für esterbauer-haus.com. Reines HTML/CSS/JavaScript,
ohne Build-Schritt und ohne externe Abhängigkeiten (Schriften liegen lokal – DSGVO-freundlich).

## Ansehen

```bash
cd esterbauer-haus
python3 -m http.server 8000
# dann http://localhost:8000 öffnen
```

Direktes Öffnen von `index.html` funktioniert auch, ein lokaler Server ist aber näher am Live-Betrieb.

## Aufbau

| Ordner | Inhalt |
| --- | --- |
| `index.html` | gesamte Seite (One-Pager mit Sprungmarken) |
| `css/style.css` | Gestaltung, Schriften, Breakpoints (1400 / 1180 / 1024 / 760 px) |
| `js/main.js` | Interaktionen: Header, Häuser-Slider, Projektfolder-Konfigurator, Bauablauf, Zeitraffer, Referenzen-Galerie, Stimmen, Zeitstrahl, Formulare |
| `img/` | Bilder als WebP (aus der bestehenden Website übernommen) |
| `video/` | gekürzter Zeitraffer der Baustelle Oberndorf |
| `fonts/` | Barlow, Barlow Condensed, JetBrains Mono (OFL-Lizenz) |

Texte, Bilder und Kontaktdaten stammen von der bestehenden Website esterbauer-haus.com.

## Offene Punkte vor dem Livegang

- **Formulare**: Anfrage und Katalog öffnen derzeit das E-Mail-Programm (`mailto:`). Für echten Versand
  braucht es einen Formular-Endpunkt am Server (inkl. Spam-Schutz).
- **3D-Rundgang**: Link zeigt auf die bestehende Seite `/3d-rundgang/`. Wenn gewünscht, den
  Matterport-Link direkt einbinden.
- **Datenschutzerklärung**: verlinkt auf die bestehende Seite; Impressum ist im Footer.
- **Bildrechte**: einige Bilder stammen von Adobe Stock – Lizenz für die neue Verwendung prüfen.
- **Konfigurator**: Haustypen und Wohnflächen (`SIZES` in `js/main.js`) mit dem aktuellen Angebot abgleichen.
- `noindex` im `<head>` entfernen, sobald die Seite live gehen soll.
