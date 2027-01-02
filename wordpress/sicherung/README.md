# Sicherung

WordPress-Plugin für Sicherungen und Umzüge. Es sichert Datenbank und
Dateien, spielt Sicherungen auf derselben Seite zurück und erstellt
Umzugspakete mit einer eigenständigen `installer.php` für den neuen Server.

Alles läuft in kleinen Schritten, auch auf Shared Hosting mit 30 Sekunden
Zeitlimit.

- WordPress ab 5.6, PHP 7.4 bis 8.3 (64 Bit), MySQL oder MariaDB
- PHP-Erweiterungen: `zip` (ZipArchive), `zlib`, `mysqli`
- Lizenz: GPL-2.0-or-later

## Installation

1. Den Ordner `sicherung` nach `wp-content/plugins/` kopieren, oder ihn als
   ZIP über *Plugins → Installieren → Plugin hochladen* hochladen.
2. Das Plugin aktivieren.
3. Die Bedienung findet sich unter *Werkzeuge → Sicherung*.

Beim Aktivieren legt das Plugin den Ordner `wp-content/sicherung-<zufall>/`
an. Er enthält eine `.htaccess` (Zugriff gesperrt), eine `web.config` (IIS)
und eine leere `index.php`. Sicherungen gibt es nur über den Download-Knopf.
Dieser prüft die Berechtigung (Administrator) und eine Nonce. Eine direkte
Adresse wird nie angezeigt.

## Sicherung erstellen

Unter *Werkzeuge → Sicherung* einen dieser Knöpfe drücken:

- **Sicherung erstellen**: Datenbank und alle Dateien des WordPress-Ordners
- **Nur Datenbank**
- **Umzugspaket erstellen**: vollständige Sicherung plus `installer.php`

Während der Sicherung die Seite offen lassen. Der Fortschrittsbalken zeigt,
was gerade passiert. Wird die Seite geschlossen, geht es nach dem Neuladen
weiter. Nach etwa zwei Minuten übernimmt außerdem WP-Cron.

In der Liste darunter lassen sich Sicherungen herunterladen, löschen und
zurückspielen. Es werden nur die letzten N Sicherungen behalten (Einstellung
*Sicherungen behalten*, Standard 5).

**Immer ausgeschlossen:** der eigene Sicherungsordner, Cache-Ordner
(`wp-content/cache/`, `litespeed/` …), die Ordner anderer
Sicherungs-Plugins (Duplicator, UpdraftPlus, All-in-One WP Migration,
BackWPup …), `.git/` und `.svn/` sowie eigene WordPress-Installationen in
Unterordnern. Unter *Zeitplan & Einstellungen* lassen sich weitere Regeln
eintragen, eine pro Zeile:

```
wp-content/uploads/videos
*.log
wp-content/**/node_modules/
```

### Zeitplan

Unter *Zeitplan & Einstellungen* lässt sich „täglich“ oder „wöchentlich“
mit Uhrzeit wählen (Zeitzone aus *Einstellungen → Allgemein*). Geplante
Sicherungen laufen über WP-Cron und dieselben kleinen Schritte. Schlägt eine
geplante Sicherung fehl, bekommt die Admin-Adresse auf Wunsch eine E-Mail.

WP-Cron läuft nur, wenn die Seite besucht wird. Für genaue Zeiten beim
Hoster einen echten Cronjob einrichten, zum Beispiel alle 5 Minuten
`wget -q -O - https://example.at/wp-cron.php?doing_wp_cron`, und in der
`wp-config.php` `define( 'DISABLE_WP_CRON', true );` setzen.

## Auf derselben Seite zurückspielen

In der Liste *Wiederherstellen* wählen und festlegen, was zurückgespielt
wird (Datenbank, Dateien). Dann zur Bestätigung **WIEDERHERSTELLEN**
eintippen.

- Die Datenbank wird zuerst in Zwischentabellen eingespielt. Erst am Ende
  werden alle Tabellen auf einen Schlag getauscht. Bricht der Vorgang
  vorher ab, bleibt die Seite unverändert.
- Die aktuelle Anmeldung bleibt erhalten.
- Das Plugin selbst, der Sicherungsordner und (ohne eigene Auswahl) die
  `wp-config.php` werden nicht überschrieben.
- Dateien, die erst nach der Sicherung dazugekommen sind, bleiben liegen.
- Zurückspielen geht nur auf derselben Adresse. Für eine andere Adresse
  ist das Umzugspaket da.

## Website umziehen mit installer.php

1. Auf der alten Seite **Umzugspaket erstellen** drücken. Am Ende erscheint
   ein **Zugangsschlüssel** (`XXXX-XXXX-XXXX-XXXX-XXXX`). Diesen notieren.
   Er lässt sich auch später über *Schlüssel anzeigen* abrufen.
2. Bei dieser Sicherung **Archiv** und **Installer** herunterladen.
3. Auf dem neuen Server eine leere Datenbank anlegen.
4. Beide Dateien in den (leeren) Zielordner hochladen, also `installer.php`
   und `sicherung-….zip`.
5. `https://neue-adresse.at/installer.php` im Browser öffnen und dann:
   - den Zugangsschlüssel eingeben,
   - die Prüfung ansehen (PHP-Version, Erweiterungen, Speicherplatz),
   - die neuen Datenbankdaten eingeben und *Verbindung testen* drücken,
   - die neue Adresse prüfen und *Umzug starten* drücken.
6. Der Installer entpackt die Dateien, spielt die Datenbank ein und ersetzt
   die alte Adresse und den alten Serverpfad überall in der Datenbank. Das
   gilt auch für serialisierte Daten (Widgets, Theme- und
   Page-Builder-Einstellungen) und für JSON mit `\/`. Außerdem passt er die
   `wp-config.php` an (neue Datenbankdaten) und legt eine passende
   `.htaccess` an. Die alte bleibt als `.htaccess.sicherung-alt` erhalten.
7. Am Ende **Installer jetzt löschen** drücken. Das löscht Installer,
   Statusdateien und auf Wunsch das Archiv. Nach einem erfolgreichen Umzug
   ist der Installer ohnehin gesperrt.
8. Auf der neuen Seite anmelden (gleiche Zugangsdaten wie vorher) und unter
   *Einstellungen → Permalinks* einmal speichern.

Sicherheit: Der Installer arbeitet nur mit dem richtigen Schlüssel. Nach
20 Fehlversuchen in 15 Minuten sperrt er sich vorübergehend. Die
Datenbankdaten bleiben auf dem Server und werden nie an den Browser
zurückgeschickt.

## Grenzen

- **Multisite:** Netzwerke werden gesichert, aber nicht zurückgespielt oder
  umgezogen.
- Gesichert werden alle Tabellen mit dem WordPress-Präfix (z. B. `wp_`).
  Tabellen ohne dieses Präfix, Views, Trigger und gespeicherte Prozeduren
  sind nicht dabei. Das Präfix bleibt beim Umzug gleich.
- Die SQL-Datei des Installers kennt kein `DELIMITER`. Fremde Dumps mit
  Prozeduren lassen sich damit nicht einspielen.
- **nginx:** `.htaccess` wirkt dort nicht. Geschützt ist der
  Sicherungsordner dann nur durch seinen zufälligen Namen. Besser in der
  nginx-Konfiguration sperren:
  `location ~ ^/wp-content/sicherung- { deny all; }`
- Serialisierte Daten mit PHP-Enums (PHP 8.1+) und beschädigte
  serialisierte Werte werden nicht verändert. Der Installer meldet ihre
  Anzahl.
- Liegt `wp-content` außerhalb des WordPress-Ordners (`WP_CONTENT_DIR`
  woanders), ist dieser Ordner nicht in der Sicherung. Eine `wp-config.php`
  einen Ordner über WordPress wird mitgesichert.
- Sehr große Einzeldateien und Datenbanken gehen, brauchen aber
  entsprechend viele Schritte. Es wird mindestens so viel freier
  Speicherplatz gebraucht, wie das Archiv groß wird. Vor dem Start wird auf
  mindestens 100 MB geprüft.
- Das Plugin ersetzt keine externe Sicherung. Sicherungen regelmäßig
  herunterladen und woanders aufbewahren.

## Wenn ein Schritt fehlschlägt

- **Meldung im Plugin:** Die Meldung und das Protokoll unter dem
  Fortschrittsbalken lesen. *Fortsetzen* versucht den Schritt erneut.
  *Abbrechen* verwirft den Vorgang, die alten Sicherungen bleiben.
- **Zeitüberschreitung oder Fehler 500/503/504:** Das Plugin erkennt einen
  abgebrochenen Schritt und macht danach mit kürzeren Schritten weiter.
  Passiert es öfter, unter *Zeitplan & Einstellungen → Dauer eines
  Schritts* einen kleineren Wert eintragen (z. B. 5 Sekunden).
- **Speicher voll:** Alte Sicherungen löschen oder große Ordner ausschließen
  (z. B. Videos). Mit *Große Dateien überspringen* lassen sich Dateien ab
  einer Größe weglassen.
- **Installer bricht ab:** *Erneut versuchen* setzt den Schritt fort. *Von
  vorne beginnen* startet den Umzug neu (die Datenbankdaten müssen dann
  erneut eingegeben werden). Bei Fehlern mit Sortierungen
  (`utf8mb4_0900_ai_ci` von MySQL 8 auf älterem MariaDB) weicht der
  Installer selbst auf eine passende Sortierung aus.
- **„Zugriff verweigert“ beim Datenbanktest:** Benutzer, Passwort und
  Datenbank-Server beim Hoster prüfen. Häufig ist der Server nicht
  `localhost`, sondern ein eigener Name, manchmal mit Port
  (`db.example.at:3307`) oder Socket (`localhost:/pfad/mysql.sock`).
- **Seite nach dem Umzug ohne Layout oder mit alten Links:** Cache-Plugins
  und den Browser-Cache leeren und die Permalinks einmal speichern.

## Für Entwickler: Tests

```
php tests/run.php                  # Unit-Tests ohne WordPress/Datenbank
php tests/run.php search           # nur Tests, deren Name „search“ enthält
SICHERUNG_TEST_BIG=1 php tests/run.php zip64   # ZIP64 mit 4-GB-Dateien (~5 GB Platz)

bash tests/integration/run.sh      # startet eine eigene MariaDB (nur Socket),
                                   # Sicherung → installer.php über HTTP →
                                   # Vergleich, Wiederherstellung; stoppt sie wieder
SIC_WP_CORE=/pfad/zu/wordpress bash tests/integration/run.sh wp-smoke.php
                                   # Plugin in echtem WordPress (Anmeldung,
                                   # AJAX, Download, Umzug, Cron, Deinstallation)
```

Die Integrationstests brauchen `mariadbd` (oder `mysqld`) und
`mariadb-install-db`. Der WordPress-Kern lässt sich z. B. mit
`composer require johnpbloch/wordpress-core` holen.
