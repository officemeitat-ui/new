# Einrichtung: app.cleanos.at mit Ablage in SharePoint

Die Cleanos App (Einsatzplanung, Fahrzeuge und eure Werkzeuge Wasserzähler, Objektkontrolle, Objektdoku, Mattenwechsel) ist eine reine Web-App (HTML/JavaScript). Sie braucht **keinen eigenen Server und keine Datenbank**: Anmeldung nur mit dem Firmenkonto (Microsoft 365, Tenant `a31131f2-4ccf-4eb2-ab3d-49c923c6bede` für cleanos.at / cleanconcept1), Daten als Dateien in der SharePoint-Bibliothek `Cleanos_Daten`, Zugriff über Microsoft Graph. Dauer der Einrichtung: etwa eine Stunde, Administratorrechte für Microsoft 365 und Zugang zur DNS-Verwaltung von cleanos.at nötig.

```
Browser (app.cleanos.at)
   │  1. Seite nur nach Microsoft-Anmeldung mit Firmenkonto (eigener Tenant, keine Gäste)
   │  2. dieselbe Anmeldung holt das Graph-Token (MSAL, ohne zweite Eingabe)
   │  3. Microsoft-Gruppen im Token → Rolle → sichtbare Bereiche und lesbare Ordner
   ▼
Microsoft Graph ──► SharePoint cleanconcept1 → Bibliothek Cleanos_Daten → Plattform/
                         ├─ objekte/objekte.json          Objekte (alle Gruppen lesen)
                         ├─ daten/stammdaten.json         Mitarbeitende, Leistungen, Regeln
                         ├─ plaene/2026/2026-10-26.json   Einteilung + Protokoll je Woche
                         ├─ personal/abwesenheiten.json   Urlaub, Krankenstand (nur Vollzugriff)
                         ├─ lohn/zeitkonto.json           Salden, Löhne (nur Vollzugriff, Lohn)
                         ├─ fahrzeuge/                    Fahrzeuge, Reifen, Service
                         ├─ reklamationen/                Reklamationen je Objekt
                         ├─ kalkulation/                  Objektkalkulation (Löhne, Margen)
                         ├─ material/                     Material & Lager (Artikel, Bestellungen)
                         ├─ schluessel/                   Schlüsselbuch
                         ├─ nachweise/                    Leistungsnachweis (Versand-Vermerke)
                         ├─ unterweisungen/               Unterweisungen & Fristen je Person
                         ├─ anlagen/                      Anlagen & Prüffristen je Objekt (Fotos, Prüfberichte)
                         ├─ regie/                        Regieberichte (Unterschrift, Fotos und PDF unter regie/nachweise/)
                         ├─ qualitaet/                    Qualitätsmessung je Objekt (Fotos der Mängel, Berichte)
                         ├─ arbeitsschutz/                Betriebsanweisungen, Evaluierung (PDFs und Sicherheitsdatenblätter unter dokumente/)
                         ├─ zufriedenheit/                Kundenzufriedenheit (Umfrage-Runden, Antworten)
                         ├─ aufgaben/                     Interne Aufgaben (wer macht was bis wann, alle Büro-Rollen)
                         ├─ bewerbung/                    Bewerbungen mit Lebenslauf (nur Personalverwaltung, Vollzugriff)
                         ├─ eintritt/                     Eintritts- und Austritts-Checklisten (auch Lohnverrechnung)
                         ├─ matten/matten.json            Mattenwechsel-Modul: Liegeplätze, Gebiete, Einstellungen (Mattenwechsel Büro)
                         ├─ matten/einsaetze-2026.json    Einsätze des Mattenwechsels, eine Datei je Jahr (im selben Ordner)
                         ├─ matten/touren/<Jahr>/          Touren, eine Datei je Tour (Büro plant und gibt frei, Fahrer arbeiten ab)
                         └─ exporte/2026/KW44_2026/       Excel- und PDF-Wochenpläne
```

Jeder Ordner bekommt in SharePoint die Rechte der passenden Microsoft-Gruppe (Schritt 1). Wer welche Bereiche sieht, steht in [PLATTFORM.md](PLATTFORM.md#rollen).

SharePoint führt für jede Datei einen **Versionsverlauf**. Jede frühere Fassung lässt sich dort wiederherstellen.

**Regelmäßig sichern:** Der Versionsverlauf hilft nicht, wenn ein ganzer Ordner gelöscht oder die Bibliothek weg ist. Deshalb mit Vollzugriff unter *Verwaltung → Datensicherung* regelmäßig (Vorgabe: alle 30 Tage, die App erinnert in „Zu erledigen“) alle Daten als ZIP-Datei mit Prüfsummen herunterladen, auf Wunsch mit PDFs und Fotos, und an einem sicheren Ort außerhalb von SharePoint ablegen (z. B. verschlüsselter Datenträger im Büro; die Datei enthält Personaldaten). Eine Sicherung lässt sich dort jederzeit prüfen und mit dem aktuellen Stand vergleichen; zurückgespielt werden nur einzeln gewählte Dateien, der vorherige Stand bleibt unter `Plattform/_Sicherung/<Datum>/` ([PLATTFORM.md](PLATTFORM.md#datensicherung)).

## 1. SharePoint-Website vorbereiten

1. Die vorhandene Ablage der bisherigen Werkzeuge wird weiter genutzt: `https://cleanconcept1.sharepoint.com`, Bibliothek **Cleanos_Daten**. Den Ordner `Plattform` mit seinen Unterordnern legt die App beim ersten Start mit Vollzugriff selbst an.
2. **Microsoft-Gruppen anlegen** (Entra ID → Gruppen, Typ Sicherheit): „App Cleanos – Vollzugriff“, „App Cleanos – Objektmanagement“, „App Cleanos – Vorarbeiter“, „App Cleanos – Mattenwechsel“ (Rolle Mattenwechsel Büro), bei Bedarf „App Cleanos – Fahrer Mattenwechsel“, Mitglieder eintragen. Objekt-IDs notieren (Schritt 3).
3. **Ordnerrechte setzen** (Schritt 1): nach dem ersten Start je Unterordner von `Plattform` die Vererbung beenden und nur die Gruppen laut Tabelle in [PLATTFORM.md](PLATTFORM.md#daten-wirklich-trennen-sharepoint-rechte-je-ordner) eintragen. Die App zeigt dieselbe Tabelle unter **Stammdaten → Berechtigungen**.

Ohne passende SharePoint-Rechte kommt niemand an die Daten, auch nicht mit einem anderen Programm. Die App selbst fragt zusätzlich nur die Ordner an, die die eigene Gruppe braucht.

## 2. App in Entra ID registrieren

Im [Microsoft Entra Admin Center](https://entra.microsoft.com) → *Identität → Anwendungen → App-Registrierungen → Neue Registrierung*:

| Feld | Wert |
|---|---|
| Name | Cleanos App |
| Unterstützte Kontotypen | Nur Konten in diesem Organisationsverzeichnis (einzelner Mandant) |
| Umleitungs-URI | Plattform **Single-Page-Anwendung (SPA)**: `https://app.cleanos.at/` |

Danach:

1. Unter *Authentifizierung* eine zweite SPA-URI für Tests ergänzen: `http://localhost:8080/`
2. Nur für Azure (Schritt 4, Variante B): unter *Authentifizierung* Plattform **Web** hinzufügen mit der Umleitungs-URI `https://app.cleanos.at/.auth/login/aad/callback` und **ID-Token** aktivieren. Das ist die Anmeldung, die dort die ganze Seite schützt. Auf dem World4You-Webspace (Variante A) entfällt das.
3. Nur für Azure: unter *Zertifikate & Geheimnisse* einen **geheimen Clientschlüssel** anlegen (für den Seitenschutz in Azure Static Web Apps).
4. Unter *API-Berechtigungen → Berechtigung hinzufügen → Microsoft Graph → Delegierte Berechtigungen*: **User.Read**, **Sites.ReadWrite.All** und **Mail.Send** (Versand aus dem Dienstplan und aus den Werkzeugen: Wasserzähler-Bericht, Objektblatt, Lieferschein; für ein gemeinsames Postfach zusätzlich **Mail.Send.Shared**, siehe unten). Für den Termin der Nachkontrolle im Werkzeug Objektkontrolle zusätzlich **Calendars.ReadWrite**; für die Routen im Mattenwechsel *Azure Maps → user_impersonation*. Anschließend **Administratorzustimmung erteilen**. Die Werkzeuge in der App nutzen diese Registrierung (eine Anmeldung für alles); fehlt die Zustimmung zu Mail.Send oder Kalender, laufen sie ohne Direktversand bzw. Termin weiter.
5a. Nur wenn die Werkzeuge auch **allein** geöffnet werden sollen („Eigenes Fenster“): in den bisherigen Registrierungen der Werkzeuge je eine SPA-Umleitungs-URI ergänzen, z. B. `https://app.cleanos.at/werkzeuge/wasserzaehler/`, `…/objektkontrolle/`, `…/objektdoku/`, `…/mattenwechsel/`. In der App selbst braucht es das nicht.
5. Unter *Tokenkonfiguration → Gruppenanspruch hinzufügen*: **Sicherheitsgruppen**, beim ID-Token „Gruppen-ID“. Damit kommen die Microsoft-Gruppen ins Token und die App weiß sofort, wer was darf. Fehlt der Anspruch (oder ist jemand in sehr vielen Gruppen), fragt die App die Gruppen beim Start selbst bei Microsoft Graph nach (`/me/transitiveMemberOf`, dafür reicht **User.Read**; verschachtelte Gruppen zählen mit). Ohne Netz nimmt sie den zuletzt gelesenen Stand, höchstens 14 Tage alt.
6. Von der *Übersicht* die **Anwendungs-ID (Client)** notieren. Die Verzeichnis-ID ist schon eingetragen (`a31131f2-4ccf-4eb2-ab3d-49c923c6bede`).
7. Empfohlen: unter *Unternehmensanwendungen → Cleanos App → Eigenschaften* **Zuweisung erforderlich = Ja** und unter *Benutzer und Gruppen* die Gruppen zuweisen (Gruppen zuweisen braucht Entra ID P1, sonst die Personen einzeln). Dann kann sich niemand sonst aus dem Tenant überhaupt anmelden. Wer angemeldet ist, aber keiner Gruppe angehört, sieht in der App nichts und lädt keine Daten. **Wichtig:** Wer nicht zugewiesen ist, bekommt bei Microsoft „Leider können wir Sie nicht anmelden“ mit **AADSTS50105**. Bei zugewiesenen Gruppen zählen nur **direkte** Mitglieder (keine verschachtelten Gruppen). Nach dem Neuladen geht es manchmal noch, solange die gespeicherte Anmeldung reicht; sobald Microsoft neu prüft, kommt die Meldung wieder. Also alle, die die App nutzen, zuweisen: Vollzugriff (Büro, IT, Verwaltung) ebenso wie Objektmanagement, Objektleitung usw. **Ohne Entra ID P1** (Hinweis „Gruppen sind in Ihrer Active Directory-Planebene nicht für die Zuweisung verfügbar“) lassen sich nur Personen einzeln zuweisen; dann ist **„Zuweisung erforderlich = Nein“** meist die bessere Wahl (entschieden 11.11.2026): Jedes Firmenkonto kann sich anmelden, Gäste lehnt die App ab, und wer keiner Rolle angehört (Gruppe bzw. E-Mail in `access`), sieht in der App nichts und lädt keine Daten. Die Daten schützen die SharePoint-Rechte (die App arbeitet mit den Rechten der Person). KI (`ki.php`) und Routing (`routing.php`) prüfen die Rolle am Webspace selbst: E-Mail in `access.planners` bzw. `access.members` oder Mitglied einer Gruppe aus `access.groups` (über Microsoft Graph, auch verschachtelt); App-Rollen aus Entra zählen dort nicht.
8. Alternativ zu den Gruppen-IDs: App-Rollen anlegen (`disposition`, `objektmanagement`, `vorarbeiter`, …) und den Gruppen zuweisen, siehe [PLATTFORM.md](PLATTFORM.md#variante-mit-app-rollen-entra-id-p1-z-b-microsoft-365-business-premium).

Delegiert heißt: Die App darf nur, was die angemeldete Person in SharePoint ohnehin darf. Wer keinen Zugriff auf die Dienstplan-Website hat, sieht auch in der App nichts.

> Strengere Variante: Statt *Sites.ReadWrite.All* lässt sich *Sites.Selected* verwenden. Dann wird der App per Graph nur genau die Dienstplan-Website freigegeben. Das ist etwas aufwändiger und braucht ein PowerShell- oder Graph-Skript.

## 3. config.production.json ausfüllen

`config.json` enthält alles Gemeinsame (Marke, SharePoint-Adresse, Tenant). `config.production.json` enthält, was nur im Betrieb auf app.cleanos.at gilt; `npm run build` legt beides zusammen nach `dist/config.json`. Einzutragen ist nur noch die Anwendungs-ID und die Gruppen:

```json
{
  "storage": "sharepoint",
  "demo": false,
  "migrateLegacy": false,
  "sharepoint": { "clientId": "ANWENDUNGS-ID", "allowGuests": false },
  "access": {
    "planners": ["office@cleanos.at", "it@cleanos.at"],
    "groups": {
      "disposition": ["Objekt-ID Gruppe Vollzugriff"],
      "objektmanagement": ["Objekt-ID Gruppe Objektmanagement"],
      "vorarbeiter": ["Objekt-ID Gruppe Vorarbeiter"],
      "mattenwechsel": ["Objekt-ID Gruppe Mattenwechsel"]
    }
  }
}
```

Aus `config.json` gelten dazu: `"tenantId": "a31131f2-4ccf-4eb2-ab3d-49c923c6bede"`, `"siteUrl": "https://cleanconcept1.sharepoint.com"`, `"library": "Cleanos_Daten"`, `"folder": "Plattform"`.

- `sharepoint.allowGuests`: `false` = nur Konten aus dem eigenen Tenant; Gastkonten (B2B) und fremde Konten sehen „Anmeldung nicht möglich“.
- `access.groups`: je Rolle die Objekt-IDs der Microsoft-Gruppen. Wer in keiner Gruppe ist und nicht in `planners` steht, bekommt keinen Zugriff. `mattenwechsel` ist die Rolle **Mattenwechsel Büro** (Werkzeug und Mattenwechsel-Modul); Fahrer:innen ohne Büro-Aufgaben kommen bei Bedarf unter `"mattenfahrer": ["Objekt-ID Gruppe Fahrer Mattenwechsel"]` dazu (Schritt 11).
- Statt in die Datei kann die Anwendungs-ID auch als Umgebungsvariable `ENTRA_CLIENT_ID` kommen (GitHub: *Settings → Secrets and variables → Actions → Variables*).
- Zum Ausprobieren mit Beispieldaten ohne SharePoint: `DIENSTPLAN_DEMO=1 npm run build`.
- `access.planners`: E-Mail-Adressen mit Vollzugriff (Rolle `disposition`), auch ohne Gruppe. Im Betrieb sieht, wer weder hier steht noch einer Gruppe angehört, nichts.
- `access.members`, `access.roles`: Rollen per E-Mail-Liste und eigene Rollen, siehe [PLATTFORM.md](PLATTFORM.md). Rollen aus Entra ID (App-Rollen) wirken ohne Eintrag hier. `access.roles.<rolle>.leiste`: Vorgabe der Leiste unten am Handy für diese Rolle (Schritt 6); ein Eintrag für eine eingebaute Rolle ändert nur, was er angibt.
- Ablage gemeinsam mit den bisherigen Werkzeugen: `"siteUrl": "https://cleanconcept1.sharepoint.com"`, `"library": "Cleanos_Daten"`, `"folder": "Plattform"`. Ein Unterordner je Berechtigung (`objekte/`, `daten/`, `plaene/`, `personal/`, `lohn/`, `fahrzeuge/`, `reklamationen/`, `kalkulation/`, `exporte/`), jeder mit eigenen SharePoint-Rechten. Die Werkzeuge speichern wie bisher in ihren eigenen Ordnern derselben Bibliothek (`Wasserzähler - Ablesung`, `Objektpruefprotokolle`, `Objektdoku`, `Mattenwechsel`).
- `refreshSeconds`: wie oft die App prüft, ob jemand anderes gespeichert hat. Ohne Netz Erfasstes wird zusätzlich sofort gespeichert, sobald wieder Netz da ist.
- `tools`: `false` blendet die Werkzeuge aus (z. B. für eine Vorschau ohne Firmendaten); Standard: eingeblendet.
- `weather`: `false` blendet *Wetter & Winterdienst* aus; Standard: eingeblendet (Daten von GeoSphere Austria, Orte je Revier unter *Regeln & Feiertage*).
- `features.pdf`: PDF-Wochenpläne (Download, Teilen, beim Veröffentlichen nach SharePoint in den Ordner `PDF`).
- `features.mail`: E-Mails direkt aus der App senden – Wochenpläne mit PDF, Exporte und Berichte als Anhang, Aufgaben mit Kalender-Erinnerung, „Zu erledigen“ (siehe [PLATTFORM.md](PLATTFORM.md#e-mail-aus-der-app)). Ohne den Schalter öffnet die App das E-Mail-Programm und lädt die Anhänge herunter. Gesendet wird aus dem Postfach der angemeldeten Person. Mit `mail.from` (z. B. `dienstplan@cleanos.at`) aus einem freigegebenen Postfach: dafür braucht die Disposition dort die Berechtigung „Senden als“ und die App **Mail.Send.Shared**. Die E-Mail-Adressen stehen bei den Mitarbeitenden.
- `brand.contact`: Satz unten auf jedem PDF, z. B. „Fragen zum Dienstplan: Disposition, Tel. …“.
- `brand.colors`, `brand.logoOnLight`: Markenfarben und Logo für die PDFs (Cleanos-Blau `#0c6cb4`, Grün `#9cc654`).
- `brand.theme`, `brand.themes`: Farbschema für alle und die wählbaren Marken-Farbschemata (`cleanos`, `cleanos-nacht`). Jede Person kann unter „Darstellung“ für ihr Gerät ein anderes Schema, hell/dunkel und die Schriftgröße wählen (siehe README, Corporate Design und Darstellung).
- `dist/config.json` kann jederzeit am Server geändert werden (z. B. eine neue Gruppen-ID), ohne neuen Build.

## 4. Hosting auf app.cleanos.at

Erst `npm ci && npm run build` ausführen (oder das fertige Paket `cleanos-app-webserver.zip` nehmen). Der Ordner `dist/` enthält dann alles, was auf den Server muss. Die Daten liegen nie auf dem Webserver, sondern immer in SharePoint (Microsoft Graph).

### Variante A: World4You-Webspace (für Cleanos, ohne GitHub)

1. Im World4You-Kundenbereich die Subdomain **app.cleanos.at** anlegen, mit eigenem Ordner (z. B. `/app`).
2. Für die Subdomain **HTTPS** einschalten: das SSL-Zertifikat aktivieren (Let's Encrypt, sofern im Paket enthalten, sonst ein Zertifikat bei World4You dazunehmen) und, wenn angeboten, die Weiterleitung von http auf https. Ohne HTTPS geht die Microsoft-Anmeldung nicht. Wer doch `http://` aufruft, wird von der App selbst auf https umgeleitet.
3. Den **Inhalt** von `dist/` (bzw. des entpackten Pakets) per FTP in den Ordner der Subdomain laden (nie in den Hauptordner des Webspace: Dort liegt die Homepage, z. B. WordPress mit `wp-admin`, `wp-content`, `index.php`; siehe „Versehentlich in den Ordner der Homepage geladen“ weiter unten), mit `npm run hochladen` (siehe unten) oder z. B. mit FileZilla (FTP-Zugangsdaten im World4You-Kundenbereich). Wichtig: die drei Dateien **`.htaccess`** (im Hauptordner, in `app/` und in `werkzeuge/`) mit hochladen. Sie beginnen mit einem Punkt und sind manchmal versteckt; in FileZilla unter *Server → Anzeigen versteckter Dateien erzwingen*.
4. Prüfen: `https://app.cleanos.at` öffnen, es kommt die Microsoft-Anmeldung. Fehlt in `config.json` noch die Anwendungs-ID, zeigt die App stattdessen die Einrichtungsschritte mit den genauen Werten für diese Adresse (Umleitungs-URI, Verzeichnis-ID, Berechtigungen). Dort die Anwendungs-ID einfügen, „config.json erstellen“, die Datei hochladen und die Seite neu laden. In den Entwicklertools des Browsers (F12 → Netzwerk → `index.html` → Antwort-Header) steht `Content-Security-Policy`. Fehlt der Header, ist die `.htaccess` nicht angekommen oder das Apache-Modul *mod_headers* ist aus: beim World4You-Support nachfragen. Die App läuft auch dann, nur ohne diese zusätzliche Absicherung.

   **PHP 8 und Systemcheck:** Im World4You-Kundenbereich für die Subdomain **PHP 8.0 oder neuer** einstellen (`mein-plan.php` braucht PHP 8) und für Winterdienst-Fotos `upload_max_filesize` sowie `post_max_size` auf mindestens 8 MB. Danach in der App mit Vollzugriff **Stammdaten → Systemcheck** öffnen: Die App prüft HTTPS, Sicherheitsregeln (`.htaccess`), ob `privat/` von außen gesperrt und für PHP beschreibbar ist, PHP-Version und Erweiterungen (`system.php`), ob der Webspace GeoSphere erreicht, ob Alarm-Datei und `mitarbeiter.json` da sind und die Schlüssel passen, wann die Cronjobs zuletzt liefen, und ob die Daten in SharePoint liegen. Je Punkt steht, was zu tun ist; „Bericht kopieren“ für IT oder Support. Nur lesend, es wird nichts verändert.

5. **Wetter:** `wetter.php` liegt mit im Paket. Die App holt Vorhersage und Warnungen zuerst direkt bei GeoSphere Austria; nur wenn der Browser das nicht darf, fragt sie über diese Datei am Webspace (World4You-Webspaces können PHP, nichts einzustellen). Prüfen: `https://app.cleanos.at/wetter.php?art=warnungen&lat=47.8095&lon=13.055` zeigt JSON. Kommt stattdessen der PHP-Text, ist PHP für die Subdomain aus.
6. **Schnee-Alarm** (optional, weckt das Winterdienst-Team; siehe [PLATTFORM.md](PLATTFORM.md#schnee-alarm-das-team-wecken)):
   - In der App unter *Wetter & Winterdienst → Alarm einrichten* Orte und Personen wählen, dann **„Alarm-Datei herunterladen“**. Die Datei `wetter-alarm.json` per FTP in den Ordner **`privat/`** der App laden (liegt im Paket, die `.htaccess` dort sperrt ihn für den Browser). PHP muss in `privat/` schreiben dürfen (Stand der Alarme; bei World4You ist das so, sonst Ordnerrechte 755 bzw. 775 setzen).
   - **Cronjob alle 2 bis 5 Minuten** (höchstens alle 10; so oft wird auch der Weckruf wiederholt): Bietet das World4You-Paket Cronjobs an (Kundenbereich), dort `php wetter-alarm.php` im Ordner der App bzw. die Adresse aus dem Dialog eintragen. Sonst einen Cron-Dienst im Internet (z. B. cron-job.org) die Adresse `https://app.cleanos.at/wetter-alarm.php?aktion=pruefen&schluessel=…` alle 10 Minuten aufrufen lassen. Die genaue Adresse mit Prüfschlüssel steht im Dialog. Der Prüfschlüssel erlaubt nur das Prüfen, nichts anderes.
   - Prüfen: In der App „Testalarm senden“, auf dem Handy „Bin wach“ tippen; die Karte zeigt danach „wach: …“ und „Webspace prüfte zuletzt …“. Über den Knopf „Protokoll“ einmal ein Probe-Protokoll mit Foto eintragen (Testalarme werden nicht in die App übernommen).
   - Das Winterdienst-Protokoll speichert Einträge und Fotos in `privat/winterdienst/`; dafür muss PHP dort schreiben dürfen (wie für den Stand der Alarme). Fotos kommen verkleinert an (rund 0,3 MB); lehnt der Webspace sie trotzdem ab, bei World4You die PHP-Einstellung `upload_max_filesize` auf mindestens 8 MB setzen.
   - Ab jetzt überträgt „Speichern und übertragen“ jede Änderung direkt. Ein neues Paket hochzuladen lässt `privat/wetter-alarm.json` stehen.
   - **Haupt-Gerät:** im Alarm-Dialog unter „Haupt-Gerät: alles auf einen Blick“ den Link kopieren, am Handy oder Tablet des Chefs öffnen und zum Startbildschirm hinzufügen; dort steht, wer wann bestätigt hat. Das Büro-Handy (Stufe 2) bekommt bei jeder Bestätigung eine leise Nachricht.
   - **Handys einrichten:** nach „Speichern und übertragen“ im Alarm-Dialog jeder Person ihren Link schicken („Einladung per WhatsApp“) oder „Blätter zum Einrichten (PDF)“ drucken; die Person macht die Schritte auf der Seite und tippt bei der Probe „Bin wach“. Vor dem ersten Schnee bei allen „Probe senden“; die Spalte „Handy geprüft“ muss überall „bereit“ zeigen.
   - **SMS gratis über ein eigenes Android-Handy** (optional): ein altes Android-Handy (ab Android 5) mit SIM-Karte und SMS im Tarif; die App „SMS Gateway for Android“ von github.com/capcom6/android-sms-gateway (Releases, Datei .apk) installieren, „Cloud Server“ einschalten, „Online“ wählen; die App vom Energiesparen ausnehmen; Handy am Ladegerät und im WLAN lassen. Im Alarm-Dialog unter „SMS von selbst“ Weg „eigenes Android-Handy“, Benutzername und Passwort aus der App eintragen, „Am Webspace speichern“, „Probe senden“. Das Passwort liegt nur in `privat/sms.json`.
   - **SMS über den Dienst seven.io** (optional statt des eigenen Handys, kostet einige Cent je SMS): bei seven.io ein Konto anlegen, Guthaben aufladen, unter „Entwickler“ einen API-Schlüssel erzeugen; im Alarm-Dialog unter „SMS von selbst“ den Schlüssel eintragen, den Absender leer lassen (ein Name wie „Cleanos“ muss in Österreich seit 1.10.2026 erst registriert werden, sonst kommt die SMS nicht an), „Am Webspace speichern“, „Probe senden“, dann die Personen bei „SMS“ anhaken und „Speichern und übertragen“. Der Schlüssel liegt nur in `privat/sms.json`.
   - **WhatsApp von selbst** (optional, kostet bei Meta ein paar Cent je Nachricht): (1) auf business.facebook.com ein Unternehmenskonto, auf developers.facebook.com eine App mit dem Produkt „WhatsApp“; (2) eine Absendernummer eintragen, die nicht in der normalen WhatsApp-App verwendet wird, Meta zeigt dazu die Telefonnummer-ID; (3) im WhatsApp-Manager die Vorlage `winterdienst_alarm` anlegen (Text, Beispiele und Adresse des Knopfs stehen im Alarm-Dialog zum Kopieren) und die Freigabe abwarten; (4) für einen Systembenutzer ein dauerhaftes Zugriffstoken mit dem Recht `whatsapp_business_messaging` erzeugen; (5) im Alarm-Dialog unter „WhatsApp von selbst“ Token und Telefonnummer-ID eintragen, „Am Webspace speichern“, „Probe senden“, dann die Personen anhaken und „Speichern und übertragen“. Das Token liegt nur in `privat/whatsapp.json`.
7. **Plan am Handy** (optional, Mitarbeitende sehen ihren Plan über einen persönlichen Link und schicken Anträge; siehe [PLATTFORM.md](PLATTFORM.md#plan-am-handy-mein-dienstplan)):
   - In der App unter *Mitarbeitende → Plan am Handy* einschalten, Büro-Handy (Push) bzw. E-Mail für neue Anträge eintragen, dann **„Einrichtungs-Datei herunterladen“** und `mitarbeiter.json` per FTP nach **`privat/`** laden. PHP muss dort schreiben dürfen (Ordner `privat/mitarbeiter/` legt es selbst an).
   - **Sprache je Person:** Wer wenig Deutsch spricht, bekommt im Stammblatt (*Mitarbeitende → Bearbeiten → „Sprache am Handy“*) Bosnisch/Kroatisch/Serbisch, Rumänisch, Türkisch, Ungarisch oder Englisch. Plan am Handy, Formulare, Push-Nachrichten, die Nachricht mit dem Link und der Wochenplan als PDF kommen dann in dieser Sprache; die Person kann am Handy oben rechts umstellen. Beim Einfügen aus Excel setzt die Spalte „Sprache“ sie gleich mit (z. B. „Türkisch“ oder „tr“). Objektanweisungen beim Objekt unter „Übersetzungen für Mitarbeitende“ übersetzen (von Hand oder „Mit KI übersetzen“, wenn der KI-Assistent eingerichtet ist, Schritt 8). Mit dem Paket kommt `mein-plan-texte.php` (Texte aller Sprachen) mit; es muss neben `mein-plan.php` liegen.
   - **„Speichern und übertragen“** schickt die veröffentlichten Wochen ab der Vorwoche. Prüfen: einen Link (Knopf „Link“) am Handy öffnen; es kommt „Mein Dienstplan“ mit Namen und Woche (bzw. in der Sprache der Person). Danach den Personen ihren Link schicken (WhatsApp oder E-Mail aus dem Dialog, in ihrer Sprache).
   - Ein neues Paket hochzuladen lässt `privat/mitarbeiter.json` und die Pläne stehen.
   - **Zeiterfassung** (optional, vorher mit dem Betriebsrat bzw. schriftlich regeln): im selben Dialog „Zeiterfassung ein“, „QR-Aushänge (PDF)“ drucken und je Objekt aufhängen, „Speichern und übertragen“. Für den Alarm bei Nichterscheinen einen **zweiten Cronjob alle 5 bis 10 Minuten**: `php mein-plan.php pruefen` im Ordner der App oder die Adresse aus dem Dialog (`mein-plan.php?aktion=pruefen&schluessel=…`) bei cron-job.org. Prüfen: einen Aushang mit dem eigenen Handy scannen (vorher den eigenen Link öffnen), „Kommen“ und „Gehen“ erfassen, in der App unter „Zeiterfassung“ „Jetzt abrufen“.
8. **Kundenbereich der App** (optional, Kunden sehen über einen persönlichen Link Leistungsnachweise, Winterdienst-Nachweis und Termine und melden Reklamationen; siehe [PLATTFORM.md](PLATTFORM.md#kundenbereich)). Nicht zu verwechseln mit dem World4You-Kundenbereich.
   - In der App unter *Objektservice → Kundenbereich → Einstellungen* „Kundenbereich ein“ anhaken, Büro-Handy (Push) bzw. E-Mail für neue Reklamationen, Absender, Telefon, E-Mail und die Adresse der Datenschutzerklärung (https://…) eintragen.
   - **„Speichern und übertragen“.** Läuft am Webspace schon Plan am Handy oder der Schnee-Alarm, richtet das den Webspace direkt ein. Sonst einmalig **„Einrichtungs-Datei herunterladen“** und `kundenbereich.json` per FTP nach **`privat/`** laden, danach „Speichern und übertragen“. PHP muss in `privat/` schreiben dürfen (den Ordner `privat/kundenbereich/` legt es selbst an).
   - Die PHP-Erweiterung **GD** sollte an sein (bei World4You üblich): Damit speichert `kunden.php` Fotos verkleinert und ohne Metadaten (z. B. Aufnahmeort). `upload_max_filesize` und `post_max_size` mindestens 8 MB (wie für die Winterdienst-Fotos). Der Systemcheck zeigt beides.
   - In SharePoint den Ordner `Plattform/kundenbereich` nur für Vollzugriff und die Gruppen mit Reklamationen bzw. Einsatzplanung (bearbeiten) freigeben (die Tabelle unter *Stammdaten → Berechtigungen* zeigt es). Die Fotos der Reklamationen landen in `reklamationen/fotos/`.
   - Prüfen: einen Link anlegen, „Kundenseite ansehen“, am Handy eine Probe-Reklamation mit Foto senden; nach höchstens 3 Minuten steht sie unter „Reklamationen“ (sofort: „⋯“ → „Reklamationen jetzt abholen“). Die Probe danach erledigen und den Link sperren.
   - **Rechnungen im Kundenbereich** (optional, je Link): beim Link unter „Rechnungen“ einschalten und die Kunden der Fakturierung wählen; braucht eine gültige IBAN in *Fakturierung → Einstellungen* für den QR-Code. **Angebot online annehmen** (optional): geht, sobald der Kundenbereich eingerichtet ist; die Seite braucht `kunden-unterschrift.js` (im Paket, wird mit hochgeladen). Für Verbraucher erst nach Klärung von [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md), Punkt 26. Prüfen: ein Probe-Angebot festschreiben, „Online-Annahme“, Link am Handy öffnen und annehmen; nach höchstens 3 Minuten steht es in der App unter „Zu erledigen“.
   - **Kundenzufriedenheit** (optional): braucht den eingerichteten Kundenbereich, sonst nichts am Webspace (`kunden.php` legt `privat/kundenbereich/umfrage/` selbst an). In der App unter *Objektservice → Kundenzufriedenheit → Mehr → Fragen und Einstellungen* den Rhythmus wählen (Vorgabe aus) und die Fragen prüfen, dann *Runde öffnen*. In SharePoint den Ordner `Plattform/zufriedenheit` für Vollzugriff „Bearbeiten“, für Objektmanagement und Objektleitung „Lesen“ freigeben. Vor der ersten E-Mail-Einladung [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md), Punkt 33, klären. Prüfen: eine Runde für einen Probe-Link öffnen, „Kundenseite ansehen“, am Handy mit 2 Sternen und Rückruf antworten; nach höchstens 3 Minuten steht „Kunde anrufen“ unter „Zu erledigen“ (sofort: „Mehr“ → „Antworten jetzt abholen“). Danach die Runde schließen.
   - **Aushang (QR) im Objekt** (optional): braucht den eingerichteten Kundenbereich und `aushang-texte.php` neben `kunden.php` (kommt mit dem Paket). In der App unter *Kundenbereich → Aushang (QR) → Aushang einrichten* je Objekt einschalten, das PDF drucken und aufhängen. Vorher die Datenschutzerklärung in den Einstellungen des Kundenbereichs eintragen (die Seite verlinkt sie) und den Auftraggeber informieren ([RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md), Punkt 45).
   - **Zusatzleistung anfragen** (optional, je Link): braucht den eingerichteten Kundenbereich und `zusatz-texte.php` neben `kunden.php` (kommt mit dem Paket; fehlt die Datei, bleibt der Abschnitt aus). In der App unter *Kundenbereich → Anfragen (Zusatzleistungen) → Arten und Hinweis* die Arten prüfen und je Art optional einen Artikel der Fakturierung wählen, dann beim Link „Zusatzleistung anfragen“ einschalten. Prüfen: über den Link eine Probe-Anfrage senden; nach höchstens 3 Minuten steht sie unter „Zu erledigen“. Vorher [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md), Punkt 49.
   - Ein neues Paket hochzuladen lässt `privat/kundenbereich.json` und die Daten der Links, Angebote, Aushänge und Umfragen stehen.
9. **Fahrerseite Mattenwechsel** (optional, für Fahrer **ohne Microsoft-Konto**; Fahrer mit Firmenkonto arbeiten in der App unter „Matten-Touren“; siehe [PLATTFORM.md](PLATTFORM.md#fahrerseite-am-webspace-fahrer-ohne-microsoft-konto)):
   - In der App unter *Mattenservice → Matten-Tourenplanung → Mehr → „Fahrerseite am Webspace“* einschalten, Büro-Handy (Push-Thema) bzw. E-Mail fürs Büro eintragen (Meldung bei „Kunde nicht angetroffen“ usw. und wenn eine Tour fertig ist), Frist wählen (Vorgabe 14 Tage), **„Speichern und übertragen“**. Läuft am Webspace schon Plan am Handy, der Schnee-Alarm oder der Kundenbereich, richtet das den Webspace direkt ein (dafür mit Vollzugriff speichern, der deren Schlüssel kennt). Sonst einmalig **„Einrichtungs-Datei herunterladen“** und `mattentour.json` per FTP nach **`privat/`** laden. PHP muss dort schreiben dürfen (`privat/matten/` legt es selbst an); GD und `upload_max_filesize`/`post_max_size` wie beim Kundenbereich. Mit dem Paket kommen `mattentour.php` und `mattentour.js` (im Hauptordner neben `mein-plan.php`).
   - **Fahrer ohne Konto einrichten:** *Mehr → „Fahrer (Mattenwechsel)“*, Person aus den Mitarbeitenden wählen oder „Fahrer von Hand“, bei ihr **„ohne Microsoft-Konto (Fahrerseite am Webspace)“** ankreuzen, Sprache am Handy wählen, „Speichern“. Hat die Person schon **Plan am Handy**, gilt deren Link (dafür speichert jemand, der die Mitarbeitenden sieht, z. B. Vollzugriff); sonst entsteht ein **eigener Link**. Der Dialog zeigt ihn mit „Link kopieren“, WhatsApp und E-Mail (Nachricht in der Sprache des Fahrers). „Neuer Link“ (wenn ein Handy verloren ging) macht den alten nach dem Speichern ungültig.
   - **Link:** `https://app.cleanos.at/mattentour.php?p=CODE`. Einmal am Handy öffnen, dann im Browser-Menü „Zum Startbildschirm“; das Handy merkt sich den Link. Personen mit Plan am Handy sehen dort „Matten-Tour öffnen“.
   - Prüfen: eine Probe-Tour für den Fahrer freigeben (ohne eingerichtete Fahrerseite lässt die App das nicht zu), am Handy den Link öffnen, einen Stopp mit Foto und Unterschrift abschließen; nach höchstens 2 Minuten steht der Abschluss in der App (sofort: *Mehr → Fahrerseite am Webspace → „Jetzt abholen“*), das Foto unter `matten/fotos/`. Danach die Probe-Tour im Büro korrigieren bzw. löschen. Der Systemcheck zeigt Datei, Schlüssel und noch nicht übernommene Rückmeldungen. Vor dem Einsatz [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md), Punkt 36, beachten.
   - Ein neues Paket hochzuladen lässt `privat/mattentour.json` und die Touren am Webspace stehen.
10. Optional: die alten Adressen der Werkzeuge im World4You-Kundenbereich weiterleiten, z. B. `wasserzaehler.cleanos.at` → `https://app.cleanos.at/#wasserzaehler`, `pruefprotokoll.cleanos.at` → `#objektkontrolle`, `objektdoku.cleanos.at` → `#objektdoku`, Mattenwechsel → `#matten`. Oder die alten Adressen einfach weiterlaufen lassen: Allein geöffnet melden sich die Werkzeuge wie bisher selbst an.

**Neue Fassung einspielen:** neues Paket bauen und den Inhalt hochladen (vorhandene Dateien ersetzen; alte Dateien in `app/` stören nicht), **aber `config.json` am Server nicht überschreiben**: Dort steht die Anwendungs-ID aus der Einrichtung, und im Paket fehlt sie, solange sie nicht in `config.production.json` eingetragen ist. Am besten die Anwendungs-ID nach der Einrichtung auch in `config.production.json` eintragen; dann bringt jedes Paket sie mit. Handys, Tablets und PCs holen sich die neue Fassung beim nächsten Öffnen von selbst.

**Versehentlich in den Ordner der Homepage geladen** (die Homepage cleanos.at zeigt plötzlich die App): Die `.htaccess` der App hat die der Homepage ersetzt (Startdatei `index.html`, Sicherheitsregeln, die fremde Skripte sperren, `noindex` für Google). Liegt der Ordner der Subdomain im Hauptordner (z. B. `/app`), ist mit dem Ordner `app` des Pakets auch dort die `.htaccess` ersetzt worden. Nichts ist verloren, in dieser Reihenfolge:
1. Den Ordner der Subdomain (z. B. `/app`) **nicht** löschen. Die `.htaccess` aus der obersten Ebene des Pakets hineinladen und überschreiben.
2. Im Hauptordner `index.html` der App löschen (die Homepage startet mit `index.php`) und die `.htaccess` der Homepage zurückholen. Am besten nimmt man sie aus der Sicherung des Webspace, aber nur diese Datei zurückspielen, nicht den ganzen Webspace, sonst gehen neue Daten in `privat/` verloren. Bei WordPress geht es auch so: den Inhalt durch den WordPress-Standard ersetzen und unter *Einstellungen → Permalinks* einmal „Speichern“.
3. Im Hauptordner die Ordner `assets`, `themes`, `vendor`, `werkzeuge` und `privat` der App löschen (in `privat` liegt dort nur eine `.htaccess`), ebenso PHP-Seiten der App, falls mit hochgeladen (`mein-plan.php`, `kunden.php` …), sowie `manifest.webmanifest`. Liegt dort eine `sw.js` der App, hatten Besucher die App als Service Worker geladen: Die `sw.js` dann durch eine ersetzen, die sich selbst abmeldet (fragen), statt sie nur zu löschen.
4. Das Paket in den Ordner der Subdomain laden und den Systemcheck laufen lassen. Er meldet unter „Ablage am Webspace“ eine falsche `.htaccess` im Ordner der App und die `.htaccess` der App im Ordner darüber. Wer in der Zwischenzeit Plan am Handy oder den Kundenbereich geöffnet hat, lädt die Seite einmal neu.

Seit November 2026 richtet so ein Fehlgriff im Ordner der App weniger an: Die `app/.htaccess` lässt nur Dateien mit Hash im Namen dauerhaft im Browser, und der Service Worker fragt Startseite und Konfiguration immer beim Server nach.

**Bequemer: `npm run hochladen`.** Baut und lädt per FTP hoch, in sicherer Reihenfolge (`index.html` und `sw.js` zuletzt, damit niemand eine halbe App bekommt), samt `.htaccess`, und lässt `config.json` am Server stehen, wenn es sie schon gibt. Einmalig im Projektordner eine Datei `hochladen.json` anlegen (sie kommt nicht ins Repository; die Werte stehen im World4You-Kundenbereich bei den FTP-Zugängen):

```json
{ "host": "FTP-Server laut World4You", "benutzer": "FTP-Benutzer", "ordner": "/app", "sicher": true }
```

Das Passwort fragt der Befehl jedes Mal ab (oder Umgebungsvariable `FTP_PASSWORT`); gespeichert wird es nirgends. Verbunden wird verschlüsselt (FTPS); geht das nicht, bricht der Befehl mit Erklärung ab, statt das Passwort offen zu schicken. `"sicher": false` nur, wenn der Anbieter wirklich kein FTPS kann. Weitere Schalter: `node scripts/hochladen.js --probe` (nur anmelden und Ordner zeigen), `--aufraeumen` (alte Bündel in `app/` löschen), `--config` (auch `config.json` ersetzen). Ein Bau mit Beispieldaten (ohne `config.production.json`) wird nicht hochgeladen.

**Was die `.htaccess` tut:** `npm run build` erzeugt sie aus `staticwebapp.config.json` (`scripts/htaccess.js`), also mit genau denselben Sicherheitsregeln wie auf Azure (der gebündelte Code in `app/` mit Hash im Namen bleibt ein Jahr im Browser, nur diese Dateien): Content-Security-Policy (die App lädt nur eigenen Code und spricht nur mit Microsoft, für das Wetter mit GeoSphere Austria und für die Suche von Objektadressen mit OpenStreetMap), keine Einbettung fremder Seiten, die Werkzeuge mit ihren eigenen Regeln im Rahmen der App, kein Verzeichnis-Listing, `config.json` und `index.html` nie aus dem Zwischenspeicher, `staticwebapp.config.json` und der Ordner `privat/` (Schnee-Alarm, Plan am Handy) gesperrt, Suchmaschinen ausgeschlossen (`noindex`). Mit Apache getestet, alles in `<IfModule>`: Fehlt ein Modul, gibt es keinen „500 Internal Server Error“.

**So ist die Seite geschützt:** Auf dem Webspace ist der Programmcode ohne Anmeldung abrufbar, ebenso `config.json` (Tenant-ID, Anwendungs-ID, Gruppen-IDs, die Adressen mit Vollzugriff). Das sind keine Geheimnisse und keine Kundendaten. Die **Daten** gibt es nur nach der Microsoft-Anmeldung mit dem Firmenkonto und nur, soweit das Konto in SharePoint lesen darf; Gastkonten und fremde Konten weist die App ab. Wer auch den Code hinter die Anmeldung legen will, nimmt Variante B.

**Sicherung der Daten:** Alle Daten der App liegen in SharePoint und werden mit der bestehenden Sicherung (N-able) mitgesichert; dazu kommen Versionsverlauf und Papierkorb von Microsoft 365. Am Webspace liegen in `privat/` nur Zwischenstände (Einrichtungsdateien, Pläne fürs Handy, Anträge, Stempelungen der letzten 62 Tage, Winterdienst-Protokolle bis zur Übernahme, im Kundenbereich je Link Termine und PDFs sowie die Meldungen der Kunden, für die Fahrerseite Mattenwechsel die freigegebenen Touren ohne Preise und die Rückmeldungen der Fahrer bis zur Übernahme, höchstens 14 Tage nach dem Tag der Tour; für das Google-Routing der API-Schlüssel und die Zähler je Monat in `privat/routing.json` bzw. `privat/routing-nutzung.json`). Die Einrichtungsdateien lassen sich jederzeit neu aus der App herunterladen; Fotos vom Handy löscht die App am Webspace, sobald sie in SharePoint liegen.

**Sicherung ohne GitHub:** Die Pakete `cleanos-app-quellcode.zip` und `cleanos-app.bundle` (vollständiger Verlauf) in SharePoint in einen Ordner legen, den nur Büro und IT öffnen dürfen, nicht unter `Plattform/`. Zum Weiterentwickeln mit Claude: in einer neuen Sitzung `cleanos-app.bundle` hochladen.

### Variante B: Azure Static Web Apps (ganze Seite hinter der Anmeldung, mit GitHub)

1. Im Azure-Portal eine *Static Web App* anlegen (Tarif **Standard**, Region Westeuropa). Als Quelle „Andere“ wählen. Der Standard-Tarif (rund 9 USD im Monat) ist nötig, damit sich **nur Konten aus dem eigenen Tenant** anmelden können.
2. Unter *Umgebungsvariablen* zwei Werte anlegen: **AZURE_CLIENT_ID** = Anwendungs-ID aus Schritt 2, **AZURE_CLIENT_SECRET** = der geheime Clientschlüssel.
3. Unter *Bereitstellungstoken verwalten* den Token kopieren und im GitHub-Repository als Secret **AZURE_STATIC_WEB_APPS_API_TOKEN** speichern, die Verzeichnis-ID als Variable **ENTRA_TENANT_ID** (*Settings → Secrets and variables → Actions → Variables*). Ab dann veröffentlicht `.github/workflows/ci.yml` jeden Stand auf `main` automatisch, nachdem die Tests grün sind.
4. Unter *Benutzerdefinierte Domänen*: `app.cleanos.at` hinzufügen. Beim DNS-Anbieter von cleanos.at (World4You) einen **CNAME** `app` → `<name>.azurestaticapps.net` anlegen. Azure stellt das HTTPS-Zertifikat selbst aus.
5. Optional: die alten Adressen weiterleiten wie in Variante A, Schritt 10. (Azure führt kein PHP aus: Erlaubt der Browser GeoSphere nicht direkt, bleibt das Wetter dort leer, und Schnee-Alarm, Plan am Handy, Kundenbereich und Fahrerseite Mattenwechsel brauchen dann einen eigenen Webspace mit PHP.)
6. `staticwebapp.config.json` setzt Sicherheitsheader (Content-Security-Policy) und den Seitenschutz. Diese sind mit dem Build getestet. Die Werkzeuge unter `/werkzeuge/` bekommen dieselben Regeln wie auf dem Webspace, nur dürfen sie im Rahmen der App laufen.

**So ist die Seite geschützt:** Jede Datei (auch `index.html`, `config.json` und der Programmcode) wird erst nach der Microsoft-Anmeldung ausgeliefert. `npm run build` trägt die Tenant-ID aus `config.json` (oder `ENTRA_TENANT_ID`) ein, damit lassen nur Konten des eigenen Tenants die Seite überhaupt laden. Danach meldet die App dieselbe Person ohne zweite Eingabe bei Microsoft Graph an und prüft noch einmal: Gastkonten und fremde Konten werden abgewiesen. Abmelden: Knopf „Abmelden“ (löscht auch die Kopie der Daten im Gerät) oder `https://app.cleanos.at/logout`.

- Nur für eine öffentliche Demo mit Beispieldaten: `DIENSTPLAN_PUBLIC=1 npm run build`.

## 5. Erster Start

1. `https://app.cleanos.at` öffnen und mit office@ oder it@ (Vollzugriff) anmelden. Die App legt die Ordner unter `Plattform/` an; danach die Ordnerrechte setzen (Schritt 1).
2. Die Ablage ist leer, die App zeigt „Willkommen“. Wasserzähler, Objektkontrolle, Objektdoku und Mattenwechsel brauchen nichts: Sie arbeiten mit ihren vorhandenen Daten in SharePoint weiter ([PLATTFORM.md](PLATTFORM.md#die-eigenen-werkzeuge-in-der-app)).
   - **Mitarbeitende übernehmen:** *Einstellungen → Excel-Import*, die Excel-Datei wählen (Überschrift mit Name, Beschäftigung, Wochenstunden, Team, Qualifikationen, Tage, Von, Bis) und die Vorschau übernehmen. Dazu wahlweise **Handy** (für WhatsApp), **Resturlaub** (offene Urlaubstage heute; die App zählt ab dem Tag des Einfügens weiter und nimmt den Rest ins nächste Jahr mit) und **Zeitkonto** (Plus- oder Minusstunden heute). Gibt es eine Person schon, ändert das Einfügen nur die Angaben, die in der Liste stehen: so lassen sich z. B. Handynummern mit einer Liste aus Name und Handy nachtragen.
   - **Objekte & Leistungen einfügen:** Objekt, Adresse, Revier, Leistung, Tage, Von, Bis, Personen, Stammkraft, Intervall („wöchentlich“, „14-tägig“, „monatlich“, „quartalsweise“, „halbjährlich“, „jährlich“; monatliche Leistungen finden am ersten genannten Wochentag im Monat statt und lassen sich danach unter „Objekte & Leistungen“ genauer einstellen), An Feiertagen (leer = findet statt mit Feiertagszuschlag; „entfällt“, wenn der Kunde geschlossen hat; „verschieben“), optional Fahrzeit danach (z. B. „0,5“ oder „30 min“) und Fahrtnotiz.
   - Alles geht auch ohne Liste: *Mitarbeiter:in anlegen* und *Neues Objekt* (Name, Adresse, Häkchen, Zeiten).
   - Die Spalte **Pause** (Minuten, unbezahlt) braucht es, wenn ein Einsatz mehr als die übliche halbe Stunde Pause hat (07:30–16:30 mit einer Stunde Mittag → 60). Dieselbe Liste noch einmal einzufügen legt nichts doppelt an.
   - **Unterweisungen:** Unter *Einstellungen → Excel-Import* → „Unterweisungen“ die bisherige Liste (Name, Datum bzw. „Zertifikat …“). „Aufforderungen senden“ erinnert per WhatsApp alle, die etwas nachholen müssen, und merkt das Datum.
   - **Schlüssel:** Unter *Einstellungen → Excel-Import* → „Schlüssel“ (Nummerierung, Schlüssel Nummer, Objekt, Mitarbeiter).
   - **Zuweisen:** Unter *Zuweisung* jeder Leistung ohne Stammkraft eine feste Person geben (Vorschlag übernehmen oder „Alle Vorschläge übernehmen“). Die Auslastung zeigt, wer noch Stunden frei hat. Oder von der Person aus: auf den Namen klicken, Objekt aus der Liste wählen, Leistungen zuweisen.
   - **Abwesenheiten:** Unter *Einstellungen → Excel-Import* → „Abwesenheiten“ den Urlaubsplan und laufende Krankenstände auf einmal (Name, Art, Von, Bis, Notiz oder eine Spalte „Zeitraum“). Ohne Art gilt Urlaub; ein Datum ohne Jahr meint den nächsten solchen Tag. Was es schon gibt, wird übersprungen.
   - **Etwas falsch eingefügt?** Nach jedem Einfügen einer Liste steht in der Ansicht 30 Minuten lang „Einfügen zurücknehmen“ (zwei Klicks, stellt den Bereich auf den Stand davor).
   - **Prüfen, was noch fehlt:** *Verwaltung → Systemcheck*, Reiter „Daten“. Der Daten-Startcheck zeigt je Bereich, was an Stammdaten fehlt (rot) oder lückenhaft ist (gelb): Mitarbeitende ohne Wochenstunden oder Handynummer, Objekte ohne Adresse oder Leistung, Absender und IBAN der Fakturierung, im Mattenwechsel Koordinaten, Preise, Betriebshof, Fahrer und geplante Einsätze. „Öffnen“ führt in die passende Ansicht.
   - **Mattenwechsel, Liegeplätze aus einer Liste:** *Einstellungen → Excel-Import* → „Matten-Liegeplätze“ (Gebiet, Kunde, Straße, PLZ, Ort, Liegeplatz, Anzahl, Größe, Farbe, Intervall, Letzter Wechsel, Eigentum, Hinweis; Pflicht sind Kunde und Straße). Danach dieselbe Vorschau wie bei der Übernahme aus dem Werkzeug; dieselbe Liste noch einmal einzufügen legt nichts doppelt an.
   - **Mattenwechsel nach der Übernahme:** Sind die letzten Wechsel nicht bekannt, wären alle Liegeplätze am selben Tag fällig. *Matten-Kalender* → „Mehr“ → „Rhythmus je Gebiet“ setzt je Gebiet den nächsten Wechsel und das Intervall („Wochenweise verteilen“ legt jedes Gebiet eine Woche später); danach „Einsätze planen“.
3. **Müllpläne:** Unter *Objekte & Leistungen* beim Objekt „Objekt bearbeiten“ → *Müllplan*. Abfuhrtage als Rhythmus eintragen (Tonne, z. B. „14-tägig“, und ein bekannter Abfuhrtermin) oder den Abfuhrkalender einlesen: Die meisten Gemeinden und Entsorger bieten ihn online als Kalenderdatei (.ics, „in Kalender exportieren“) an. Datei wählen oder die Termine einfügen (eine Zeile je Termin, z. B. „03.11.2026 Restmüll“). Dazu einstellen, ob die Tonnen am Vorabend oder in der Früh rausgestellt werden und ob jemand sie wieder reinstellt. Häuser derselben Straße haben meist dieselben Abfuhrtage: beim nächsten Objekt unter den Abfuhren bei „Wie bei“ das schon eingetragene Objekt wählen und „Müllplan übernehmen“ (Hinweis und zuständige Person bleiben je Objekt). „Woche planen“ teilt die Gänge danach mit ein, die Ansicht *Müllplan* zeigt, wer wann zuständig ist. Abfuhrkalender gelten meist für ein Jahr: im Dezember den neuen bei einem Objekt einlesen und für die Nachbarn übernehmen.
4. **Löhne und Überstunden:** Unter *Mitarbeitende* je Person die Lohngruppe (oder einen eigenen Stundenlohn) eintragen und, falls abweichend, wie Überstunden und Mehrarbeit behandelt werden. Unter *Regeln* die KV-Stundenlöhne und Zuschlagssätze mit der Lohnverrechnung abstimmen. Am Monatsende unter *Überstunden & Auszahlung* prüfen, je Person auszahlen oder Zeitausgleich wählen, „Monat abschließen“. Für das Lohnprogramm (BMD, RZL): einmal unter „Export Lohnprogramm“ mit der Lohnverrechnung die Lohnart-Nummern und das Dateiformat eintragen, danach jeden Monat die Datei herunterladen und einlesen. Danach öffnet sich „Auszahlungen versenden“: einmal die Adresse der Lohnverrechnung eintragen (wird gemerkt), Sammel-E-Mail mit PDF und CSV senden und auf Wunsch jeder Person ihre Aufstellung schicken (Mail.Send wie beim Versand der Wochenpläne).
5. Unter *Regeln & Feiertage* Werte aus dem Kollektivvertrag prüfen (Zuschläge, Fahrzeit, Mehrstunden für Vertretungen) und betriebsfreie Tage eintragen, an denen der Betrieb geschlossen ist. An gesetzlichen Feiertagen wird gearbeitet; Leistungen, die früher auf „entfällt“ standen, stellt ein Knopf unter „Gesetzliche Feiertage“ auf einmal auf „findet statt“ um.
6. **Erste Datensicherung:** Sobald die Stammdaten eingetragen sind, unter *Verwaltung → Datensicherung* „Umfang ermitteln“ und „Sicherung herunterladen“; danach im gewählten Abstand (Erinnerung in „Zu erledigen“).
7. Die Leiste oben führt durch die Woche: *Einteilen* → *Offene Einsätze* → *Prüfen* → *Veröffentlichen* → *Versenden*. Excel- und PDF-Wochenpläne liegen danach in `Plattform/exporte/…`, der Versand-Dialog schickt jeder Person ihr PDF (E-Mail, am Handy „Teilen“ z. B. per WhatsApp, oder als ZIP/Sammel-PDF zum Ausdrucken).

## 6. Am Handy und Tablet

`https://app.cleanos.at` im Browser öffnen und mit dem Firmenkonto anmelden. Als App auf den Startbildschirm legen:

- **iPhone/iPad:** in Safari „Teilen“ → „Zum Home-Bildschirm“
- **Android:** im Chrome-Menü „App installieren“ (oder im Dienstplan unter „Mehr“ → „Als App installieren“)
- **Windows/Mac:** in Edge oder Chrome das Installieren-Symbol in der Adressleiste

Alle Geräte arbeiten mit denselben Daten in SharePoint. Ändert jemand am PC, sieht man es am Handy beim nächsten Öffnen der App sofort. Im Betrieb steht deshalb `"storage": "sharepoint"` in `config.production.json`; im Browser-Modus (`"local"`, nur zum Ausprobieren) bleiben die Daten auf dem jeweiligen Gerät.

**Leiste unten am Handy: Vorgabe je Rolle (optional).** Ohne Eintrag gilt die eingebaute Vorgabe (mit Einsatzplanung Woche, Vertretung, „+ Abwesend“, Zettel; Ableser nur Wasserzähler, Buchhaltung Fakturierung, Einkauf, Kassenbuch, Umsatzsteuer usw., Tabelle in [PLATTFORM.md](PLATTFORM.md#leiste-unten-am-handy)). Soll eine Rolle unten etwas anderes haben, in `config.production.json` (oder `config.json` am Server, kein Build nötig) unter `access.roles` je Rolle `leiste` eintragen, höchstens vier Plätze:

```json
"access": {
  "roles": {
    "disposition": { "leiste": ["sec:finanzen", "zaehler", "kontrolle", "objektmappe"] },
    "objektleitung": { "leiste": ["week", "zaehler", "kontrolle", "sec:objekte"] }
  }
}
```

- Ein Platz ist eine **Ansicht** (wie in der Adresse, z. B. `zaehler`, `kontrolle`, `objektmappe`, `matten`, `fakturierung`, `einkauf`, `kassenbuch`, `umsatzsteuer`, `material`, `week`, `coverage`, `sheet`, `termine`, `home` für die Übersicht), ein **Bereich** des Menüs (`sec:planung`, `sec:einsatz`, `sec:objekte`, `sec:betrieb`, `sec:finanzen`, `sec:verwaltung`; öffnet beim Antippen die Liste des Bereichs) oder **`+abwesend`** (runder Knopf „+ Abwesend“, nur für Rollen, die Abwesenheiten eintragen dürfen).
- Bei eingebauten Rollen genügt `leiste`: Bereiche und Rechte (`modules`, `edit`) bleiben wie eingebaut. Eigene Rollen geben `leiste` zusätzlich zu `label`, `modules` und `edit` an.
- Was die Rolle nicht sehen darf, fällt still weg; bleibt nichts übrig, gilt die eingebaute Vorgabe. Hat jemand mehrere Rollen, kommen die Plätze in der Reihenfolge der Rollen zusammen.
- Jede Person kann die Leiste danach am eigenen Handy anpassen (Platz lange drücken oder „Mehr“ → „Leiste unten anpassen“); das gilt je Gerät und Konto und geht der Vorgabe vor. „Auf Vorgabe zurücksetzen“ holt die Vorgabe des Büros zurück.

## 7. Testen ohne SharePoint

`npm start` und `http://localhost:8080` öffnen. `config.json` allein speichert im Browser und startet mit Beispieldaten (35 Mitarbeitende, 4 veröffentlichte Wochen). Unten in der Seitenleiste „Ansicht als …“ zeigt, was Objektmanagement, Vorarbeiter usw. sehen.

## 8. KI-Assistent einschalten (optional)

Der Assistent (Knopf „Assistent“ oben, Strg+J) nutzt die Claude-API von Anthropic. Der API-Schlüssel liegt nur am Webspace in `privat/ki.json`; die App schickt ihre Anfragen über `ki.php`, das die Microsoft-Anmeldung prüft und den Schlüssel dazugibt.

1. **Konto bei Anthropic:** unter [console.anthropic.com](https://console.anthropic.com) ein Firmenkonto anlegen, Zahlungsmittel hinterlegen, unter *Limits* ein monatliches Ausgabenlimit setzen, unter *API Keys* einen Schlüssel erstellen (beginnt mit `sk-ant-`). Den Schlüssel niemandem schicken und nirgends ablegen außer im nächsten Schritt.
2. **In der App** mit Vollzugriff (office@ oder it@): Assistent → **Einstellungen** (oder in „Zu erledigen“ „KI einrichten“) → Schlüssel einfügen, Modell (empfohlen Claude Opus 5.5), **Modell für Cleo** (Vorgabe Claude Haiku 5.5, sehr günstig), Aufwand und Tageslimits wählen, speichern. Danach zeigen die Einstellungen Anfragen und geschätzte Kosten des Monats. Ab jetzt helfen der Assistent, Cleo (beantwortet Fragen ohne passendes Hilfethema mit der KI) und die KI-Knöpfe in den Bereichen – dauerhaft, auch nach jedem neuen Paket (der Schlüssel liegt in `privat/ki.json`).
3. **Termine und E-Mails:** Damit der Assistent Outlook-Termine anlegen und E-Mails senden kann, in der App-Registrierung (Entra ID) unter *API-Berechtigungen* **Calendars.ReadWrite** und **Mail.Send** (Microsoft Graph, delegiert) hinzufügen und die Administratorzustimmung erteilen. Fehlt das, sagt der Assistent, was zu tun ist; alles andere geht trotzdem.
4. **PHP-Zeitlimit:** Eine längere Aufgabe kann bis zu drei Minuten dauern. Im World4You-Kundenbereich `max_execution_time` auf 180 stellen, wenn es niedriger ist (der Systemcheck zeigt den Wert).
5. **Prüfen:** Stammdaten → Systemcheck → Abschnitt „KI-Assistent“. Dann im Assistenten „Was steht heute an?“.

6. **Belege und Diktate (KI beim Erfassen):** Für „Aus Beleg lesen (KI)“ schickt die App Fotos (verkleinert) und PDFs bis 3 MB über `ki.php`. PHP verwirft Anfragen über `post_max_size` (World4You-Kundenbereich, PHP-Einstellungen); mit 8 MB (Standard) geht alles, darunter senkt die App die Grenze für PDFs von selbst, und `ki.php` meldet eine zu große Datei verständlich. `upload_max_filesize` spielt keine Rolle (kein Formular-Upload). Vorher die Punkte in [RECHTSPRÜFUNG.md](RECHTSPRUEFUNG.md#offen-bitte-prüfen-oder-entscheiden) (Punkt 35) klären.

**Objektanweisungen übersetzen:** Ist der Assistent eingerichtet, steht beim Objekt unter „Übersetzungen für Mitarbeitende“ der Knopf „Mit KI übersetzen“. Er schickt nur den deutschen Text der Anweisung, erst nach dem Klick, und zählt wie eine Anfrage an den Assistenten (Tageslimit). Das Ergebnis ist ein Vorschlag zum Prüfen.

**Ohne eigenen API-Schlüssel?** Jede KI braucht ein Konto bei einem Anbieter, der die Rechenleistung verrechnet; ein „kostenloses“ Einbauen gibt es nicht. Am einfachsten ist das eigene Anthropic-Konto mit Monatslimit (z. B. 30 $): Cleo kostet je Frage rund 0,1 Cent, eine Aufgabe für den Assistenten einige Cent. Möglich wäre auch Claude über das eigene Microsoft-Azure-Konto (Abrechnung über Microsoft); dafür müsste `ki.php` eine zweite Adresse bekommen – auf Wunsch.

Ausschalten: in den Einstellungen „eingeschaltet“ abhaken, oder `"assistant": false` in `config.production.json` (dann fehlt auch `ki.php` im Paket). Was an Daten zu Anthropic geht und was vorher zu klären ist: [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md#ki-assistent).

## 9. Fakturierung einrichten

1. **Wer darf:** Vollzugriff ohnehin; für die Buchhaltung die Rolle `buchhaltung` (App-Rolle in Entra ID oder Microsoft-Gruppe unter `access.groups.buchhaltung`). In SharePoint den Ordner `Plattform/fakturierung` nur für Vollzugriff und Buchhaltung freigeben; die Buchhaltung braucht dazu „Lesen“ auf `objekte/`. Ebenso den Ordner `Plattform/einkauf` (Einkauf & Kasse: Lieferanten mit Bankverbindung, Eingangsrechnungen, Belege, Kassenbuch): nur Vollzugriff und Buchhaltung, „Bearbeiten“.
2. **Fakturierung → Einstellungen:** Firmenname, Anschrift, **UID-Nummer**, Telefon, E-Mail, Firmenbuch; **IBAN** (wird geprüft, ohne gültige IBAN kein QR-Code), BIC, Bank; Zahlungsziel, Standard-USt, Texte. Wer im laufenden Jahr schon Rechnungen mit anderer Software geschrieben hat: **erste Rechnungsnummer** setzen (z. B. 153), damit die Nummern fortlaufend bleiben.
3. **Mahnwesen:** Basiszinssatz der OeNB eintragen (je Halbjahr prüfen), Tage je Mahnstufe.
4. **Export:** Debitorenkonto und Erlöskonten je Steuersatz und für Reverse Charge mit der Steuerberatung abstimmen.
5. **Kunden:** „Kunden aus Objekten anlegen“, dann Rechnungsempfänger (meist die Hausverwaltung), Anschrift, UID und E-Mail ergänzen; Reverse Charge nur für Auftraggeber, die selbst Bauleistungen erbringen.
6. **Daueraufträge** je Objekt anlegen (Preis laut Vertrag, Wertsicherung mit Basis-Indexzahl), Indexzahlen monatlich eintragen. Am Monatsanfang „Monatslauf“, Entwürfe prüfen, festschreiben, senden.
7. **Winterdienst:** unter *Einstellungen → Winterdienst* die Wintersaison wählen (Vorgabe Juli bis Juni; die Saisonpauschale steht einmal je Saison mit diesem Leistungszeitraum auf der Rechnung). Preise je Objekt im Kundenblatt, Reiter „Winterdienst“ (je Einsatz oder Pauschale je Monat bzw. Saison).

Für den E-Mail-Versand braucht die App-Registrierung **Mail.Send** (wie beim Leistungsnachweis). Rechtliches: [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md#fakturierung).

## 10. Termine mit Outlook

Für das Modul Termine in der App-Registrierung (Entra ID → API-Berechtigungen → Microsoft Graph → **Delegiert**) hinzufügen und die **Administratorzustimmung** erteilen:

- **Calendars.ReadWrite**: Termin im eigenen Kalender anlegen, ändern, absagen, Frei/Belegt der Eingeladenen (falls für den KI-Assistenten schon geschehen: nichts zu tun).
- **User.ReadBasic.All**: Personen der Firma bei „Teilnehmende“ suchen (nur Name, E-Mail, Funktion). Ohne dieses Recht gehen Mitarbeitende aus dem Dienstplan und eingetippte E-Mail-Adressen trotzdem.

Danach einmal neu anmelden. Damit Mitarbeitende im Dienstplan zu Outlook passen, bei „Mitarbeitende“ die **E-Mail (Microsoft 365)** eintragen. Wer die Termine sieht und einträgt, steht in [PLATTFORM.md](PLATTFORM.md#termine-mit-outlook); die SharePoint-Rechte für den neuen Ordner `termine/` zeigt **Stammdaten → Berechtigungen**.

Das **Kalender-Abo** für Mitarbeitende (Plan am Handy) braucht nichts weiter: Es kommt mit dem neuen `mein-plan.php`.

## 11. Rechte ausbauen: eigene Gruppe je Rolle

Bisher sind die Ordner in `Cleanos_Daten` von Hand freigegeben, oft über die Gruppen der Website („Mitglieder“). Ziel: je Rolle eine eigene Sicherheitsgruppe, jeder Ordner genau für die Rollen, die ihn brauchen. Die App hilft dabei unter **Verwaltung → Berechtigungen** (nur Vollzugriff):

1. **Gruppen anlegen** in Entra ID (*Gruppen → Neue Gruppe*, Typ **Sicherheit**). Die App schlägt je Rolle einen Namen vor, z. B. `Cleanos_App_Objektleitung`, `Cleanos_App_Buchhaltung`, `Cleanos_App_Lager`, `Cleanos_App_Lohnverrechnung`, `Cleanos_App_Fuhrpark`. Mitglieder aufnehmen. Wer mehrere Aufgaben hat, kommt in mehrere Gruppen; die Rechte addieren sich.
2. **Objekt-IDs eintragen**: unter „Gruppen je Rolle eintragen“ die Objekt-ID jeder Gruppe einfügen. Das ist zunächst nur ein Entwurf in dieser Sitzung.
3. **Rechte prüfen** (als **Besitzer der Website** angemeldet, nur Besitzer sehen alle Freigaben): Die App liest die echten Freigaben aller Ordner (Hauptordner `Plattform`, seine Unterordner, die Werkzeug-Ordner) und vergleicht sie mit den Rollen, mit dem Entwurf. Je Ordner: *passt*, *fehlt*, *zu wenig*, *zu viel* (z. B. alle Mitglieder der Website auf `lohn/`), *Link* (Freigabelinks), *Ordner fehlt*.
4. **Abweichungen beheben …**: Ordner anhaken, „Jetzt ändern“. Die App vergibt fehlende Rechte (Gruppen über die Objekt-ID, Personen aus `planners` über die E-Mail, **ohne Einladungs-Mail**), legt fehlende Ordner an und entfernt überzählige Freigaben und Links. **Besitzer der Website und die eigenen Rechte fasst sie nie an.** Dabei endet die Vererbung des Ordners: SharePoint verrät nicht, ob ein Recht geerbt ist; darum vergibt die App vor dem Entfernen erst etwas (die bisherigen Rechte bleiben dabei als eigene stehen), liest neu und entfernt dann. Was nicht geht, steht im Bericht; dann in SharePoint *Zugriff verwalten*. Danach prüft die App alles neu.
   - **Vorher alle Leute in die Gruppen aufnehmen**: Wer nur über eine Website-Gruppe Zugriff hatte, verliert ihn in den geänderten Ordnern. Der Dialog warnt davor und nennt Rollen ohne Gruppe.
   - Der Hauptordner `Plattform` gehört nur dem Vollzugriff: Neue Unterordner (ein neues Modul) erben seine Rechte und sind so von Anfang an geschützt; danach einmal „Rechte prüfen“.
   - **Arbeitsschutz:** `arbeitsschutz/` bekommt Vollzugriff „Bearbeiten“, Objektleitung, Objektmanagement und Lager „Lesen“. Der Unterordner `arbeitsschutz/dokumente/sdb` (Sicherheitsdatenblätter) hat eigene Rechte, weil das Lager dort hochlädt („Bearbeiten“); „Rechte prüfen“ führt ihn als eigene Zeile und legt ihn bei Bedarf an.
5. **„Ausschnitt für config.json“** kopieren und in `config.json` am Webspace unter `"access"` übernehmen (bzw. vor dem Build in `config.production.json`). App neu laden; jede Rolle mit einem Testkonto prüfen.

Entschieden:

- **Verwaltung (entschieden 06.11.2026): Vollzugriff wie das Büro.** Die Gruppe der Verwaltung (z. B. `Cleanos_App_Verwaltung`) kommt in `config.json` zur Rolle `disposition`: `"groups": { "disposition": ["<Objekt-ID Büro/IT>", "<Objekt-ID Verwaltung>"] }`. Sollte sie später eine eigene, engere Rolle brauchen, geht das ohne Programmänderung über `"roles"` (siehe [PLATTFORM.md](PLATTFORM.md)); die Prüfung berücksichtigt eigene Rollen automatisch.

Neu (Kundenzufriedenheit, Ordner `zufriedenheit/`): Vollzugriff bearbeitet; Objektmanagement und Objektleitung **lesen** (sie sehen bei eingerichteten Revieren nur Antworten zu ihren Objekten); der Objektservice und die übrigen Rollen bekommen **keinen** Zugriff. „Rechte prüfen“ schlägt das so vor.

Neu (Bewerbungen, Eintritt & Austritt, Ordner `bewerbung/` und `eintritt/`): Für die neue Rolle **Personalverwaltung** eine Gruppe anlegen (Vorschlag `Cleanos_App_Personalverwaltung`) und unter „Gruppen je Rolle eintragen“ zuordnen. `bewerbung/` (Bewerbungen mit Lebenslauf und Unterlagen) bekommt nur Vollzugriff und Personalverwaltung, **nicht** die Lohnverrechnung und nicht die Objektleitung; `eintritt/` (Checklisten) Vollzugriff, Personalverwaltung und Lohnverrechnung. „Rechte prüfen“ rechnet beide Ordner mit. Für `bewerbung/` in den Bibliothekseinstellungen den **Versionsverlauf begrenzen** (z. B. 50 Hauptversionen) bzw. eine Aufbewahrungsrichtlinie festlegen: Gelöschte Bewerbungen stehen sonst noch in früheren Fassungen von `bewerbung.json`; gelöschte Unterlagen liegen 93 Tage im Papierkorb der Website (offener Punkt 34 in [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md)). Die E-Mail der Lohnverrechnung für „An die Lohnverrechnung“ unter *Eintritt & Austritt → Mehr → Vorlagen der Checklisten* eintragen.

Neu (Mattenwechsel-Modul, Ordner `matten/` und `matten/touren/`, Plan in [MATTENWECHSEL-PLAN.md](MATTENWECHSEL-PLAN.md)): Die bisherige Rolle `mattenwechsel` heißt jetzt **Mattenwechsel Büro**; ihre Gruppe in `config.json` (`access.groups.mattenwechsel`) gilt unverändert weiter. Sie bekommt zusätzlich „Bearbeiten“ auf `Plattform/matten/` (Liegeplätze und die Einsätze je Jahr `einsaetze-<Jahr>.json`, kein eigener Ordner) und `Plattform/matten/touren/`, „Lesen“ auf `Plattform/objekte/` (Liegeplätze hängen an den Objekten) und `Plattform/fahrzeuge/` (Fahrzeug je Tour in der Tourenplanung; ohne dieses Recht plant die App ohne Fahrzeug) und „Bearbeiten“ auf `Plattform/assistenz/` (Entscheidungen beim digitalen Mitarbeiter), dazu wie bisher „Bearbeiten“ auf `Mattenwechsel` und `Stammdaten` für das Werkzeug. Die Fakturierung sieht sie nicht; Kunde und Mattentyp stehen als Kopie am Liegeplatz. Für Fahrer:innen ohne Büro-Aufgaben eine eigene Gruppe anlegen (Vorschlag `Cleanos_App_FahrerMattenwechsel`) und der neuen Rolle **Fahrer Mattenwechsel** (`mattenfahrer`) zuordnen: nur „Bearbeiten“ auf `Plattform/matten/touren/`, **kein** Recht auf `matten/`, `fakturierung/`, `objekte/`, `daten/`. Solange die Fahrer ihre Touren noch im Werkzeug abarbeiten (Parallelbetrieb bis zur Abnahme), bleiben sie in der Gruppe Mattenwechsel. „Rechte prüfen“ rechnet beide Ordner mit und legt sie bei Bedarf an.

**Tourenplanung des Mattenwechsels einrichten** (einmalig, Mattenwechsel Büro oder Vollzugriff; *Mattenservice → Matten-Tourenplanung → Mehr*):

1. **Betriebshof und Arbeitszeit:** Name und Adresse des Betriebshofs eintragen, „Suchen“ holt die Koordinaten über OpenStreetMap (oder von Hand, z. B. aus Google Maps: Rechtsklick auf den Ort → Koordinaten). Ohne Koordinaten gibt es keinen Vorschlag. Dazu die Arbeitszeit von–bis für Fahrer ohne eigene Angabe und auf Wunsch „Touren nach Gebiet trennen“. Gespeichert in `matten/matten.json` → `settings.depot`, `settings.workday`, `settings.splitByArea`.
2. **Fahrer markieren:** „Fahrer (Mattenwechsel)“ öffnen. Wer die Mitarbeitenden sieht (Vollzugriff, Personalverwaltung …), wählt die Personen aus der Liste „Aus den Mitarbeitenden“; Personen mit der Rolle *Fahrer Mattenwechsel* (`access.members.mattenfahrer`) oder einer Qualifikation mit „Matten“ stehen oben. Das Büro des Mattenwechsels liest die Stammdaten nicht und trägt Fahrer mit Name und E-Mail von Hand ein. Je Fahrer: **E-Mail des Microsoft-Kontos** (damit die Fahreransicht die eigenen Touren erkennt), Arbeitszeit, Fahrzeug aus dem Fuhrpark (vorbelegt, wenn die Person im Fuhrpark als Fahrer:in steht), Platz für Matten (optional), Stammgebiet (optional). Gespeichert als schmale Kopie in `settings.drivers` – keine weiteren Personaldaten.
3. **Fuhrpark:** Fahrzeuge kommen aus *Fahrzeuge & Reifen* (`fahrzeuge/fahrzeuge.json`). Die Gruppe Mattenwechsel braucht dafür „Lesen“ auf `Plattform/fahrzeuge/` („Rechte prüfen“ zeigt es an).
4. **Koordinaten der Objekte:** Ein Stopp ohne Koordinaten (weder am Objekt noch am Liegeplatz) wird nicht eingeplant („keine Koordinaten“). Koordinaten im Objekt oder im Dialog des Liegeplatzes („vom Objekt“, „Suchen“) nachtragen.

Danach: Einsätze im *Matten-Kalender* planen, beim Tag „Touren planen“, „Vorschlag erzeugen“, prüfen, „Tour freigeben“. Touren liegen je Datei unter `Plattform/matten/touren/<Jahr>/<TourId>.json` (dieselben Dateien liest die Fahreransicht „Matten-Touren“); freigeben, zurücknehmen und löschen geht nur mit Verbindung.

**Lieferscheine des Mattenwechsels einrichten** (einmalig; *Mattenservice → Matten-Lieferscheine*):

1. **Wer erstellt und sendet:** Lieferscheine sind Belege der Fakturierung. Erstellen, senden und ablegen darf, wer den Mattenwechsel **und** die Fakturierung bearbeitet – der Vollzugriff oder eine eigene Rolle mit beiden Bereichen, z. B. in `config.json`: `"access": { "roles": { "mattenbuero": { "label": "Mattenwechsel Büro mit Lieferscheinen", "modules": ["matten", "mattentour", "fakturierung"], "edit": ["matten", "mattentour", "fakturierung"] } }, "groups": { "mattenbuero": ["Objekt-ID Gruppe"] } }`. Diese Gruppe braucht dann zusätzlich „Bearbeiten“ auf `Plattform/fakturierung/` („Rechte prüfen“ zeigt es an). Die Rolle *Mattenwechsel Büro* allein sieht den Stand der Lieferscheine, erstellt aber keine; die Fahrer sehen weder Belege noch Preise.
2. **Büro-Adresse:** „Mehr“ → „Einstellungen“ → „E-Mail des Büros“ (z. B. das Sammelpostfach). Sie gilt für „An Büro“ und „An beide“ (gespeichert in `matten/matten.json → settings.officeEmail`). Gesendet wird über Microsoft 365 aus dem Postfach der angemeldeten Person (**Mail.Send**, `features.mail`, wie bei den Rechnungen); ohne öffnet sich das E-Mail-Programm, der Sammelversand geht dann nicht.
3. **Je Kunde** in der Fakturierung (Kundenblatt → „Mattenwechsel“): Lieferschein-E-Mail und auf Wunsch „Lieferschein automatisch senden“ (dann geht er gleich nach dem Erstellen an den Kunden, durch die angemeldete Büro-Person). Auf Wunsch in den Einstellungen der Lieferscheine „automatisch erstellen“ (beim Öffnen durch das Büro).
4. **Nummer:** Lieferscheine zählen im Nummernkreis `LS` der Fakturierung (`LS-2026-000123`). Ist für Lieferscheine keine Stellenzahl eingestellt, trägt die App beim ersten Lieferschein aus dem Mattenwechsel 6 Stellen ein (`settings.numberDigits.lieferschein`); vorhandene Lieferscheine behalten ihre Nummer.
5. **Ablage in SharePoint:** Die PDFs liegen in der Bibliothek neben `Plattform` unter `Mattenwechsel/Kunden/<Kundennummer>/<Jahr>/<Monat>/Lieferscheine/` (die App legt die Ordner an). Wer Lieferscheine erstellt, braucht „Bearbeiten“ auf den Ordner `Mattenwechsel` (die Rolle Mattenwechsel Büro hat es für das Werkzeug schon; „Rechte prüfen“ rechnet es mit). Ohne dieses Recht bleibt der Lieferschein gültig, „Zu erledigen“ meldet „Ablage fehlgeschlagen – erneut versuchen“. Kundennummern in der Fakturierung pflegen – ohne Nummer landet das PDF unter `ohne-Kundennummer`.

**Übernahme der Mattenwechsel-Daten** (einmalig, Vollzugriff, am besten als Besitzer der Website): *Mattenservice → Matten-Liegeplätze → Übernahme aus dem Werkzeug → „Sichern und Daten des Werkzeugs lesen“*. Die App kopiert vorher `Mattenwechsel/Stammdaten/Standorte.json`, `Stammdaten/Kunden.json` und eine Liste aller Tour-Dateien nach `Mattenwechsel/_Sicherung/<Datum>/` (dafür braucht die Person „Bearbeiten“ auf `Mattenwechsel`), liest dann alle Touren unter `Mattenwechsel/Touren/` (letzter Wechsel je Liegeplatz) und zeigt die Vorschau: Kunden der Fakturierung zuordnen (fehlende nur auf Klick neu anlegen), Objekte je Adresse, Mattentypen (Artikel der Fakturierung mit der Artikelgruppe „Matten“, möglichst vorher anlegen). „Übernehmen“ und bestätigen. Die Dateien des Werkzeugs werden nie geändert; ein zweiter Lauf ändert nichts und trägt später nur Neues nach (jüngere Touren, inzwischen angelegte Mattentypen). Vorher prüfen (Entscheidung E1 im Plan), ob echte Touren in SharePoint liegen: Die Vorschau nennt Anzahl und Zeitraum der gefundenen Touren.

Neu (Qualitätsmessung, Ordner `qualitaet/`): Objektleitung, Objektmanagement und Vollzugriff bearbeiten, der Objektservice bekommt **keinen** Zugriff (er misst sich nicht selbst). Soll das Büro die Messungen nur lesen, eine eigene Rolle mit dem Modul `qualitaet` ohne Schreibrecht anlegen (Beispiel in [PLATTFORM.md](PLATTFORM.md#eigene-rollen-und-e-mail-listen)); „Rechte prüfen“ schlägt dann „Lesen“ auf `qualitaet/` vor. Für „Aus dem Raumbuch vorschlagen“ braucht die messende Rolle Leserecht auf den Ordner `Objektdoku` (bei Objektleitung und Objektmanagement schon so).


### Werkzeuge je Revier (Wasserzähler, Objektkontrolle, Objektdoku)

Entschieden am 06.11.2026. Ab Wasserzähler 1.14, Objektkontrolle 2.10 und Objektdoku 2.2 (in der App enthalten) liegen die Daten je Revier im Ordner `Revier <Name>` unter dem Grundordner des Werkzeugs, z. B. `Objektdoku/Revier Salzburg-Stadt/…`. Jede Revier-Gruppe sieht und ändert nur ihre Reviere. Die Reviere kommen aus den Objekten der App (Feld „Revier“). Reihenfolge:

1. **Je Revier eine Sicherheitsgruppe** in Entra ID, z. B. `Cleanos_App_RevierSalzburgStadt` (die App schlägt die Namen vor). Mitglieder: die Leute vor Ort in diesem Revier – zusätzlich zu ihrer Rollen-Gruppe (z. B. Vorarbeiter, Objektleitung). Wer in mehreren Revieren arbeitet, kommt in mehrere Gruppen.
2. **Verwaltung → Berechtigungen → Gruppen je Rolle eintragen → Reviere:** je Revier die Objekt-ID eintragen. Die Trennung wird erst aktiv, wenn **jedes** Revier eine Gruppe hat (sonst könnten Leute aus einem Revier ohne Gruppe nichts Neues anlegen); vorher zeigt die App, welche noch fehlen.
3. **„Ausschnitt für config.json“** übernehmen (enthält `"reviere": { "Salzburg Stadt": ["<Objekt-ID>"], … }`), App neu laden.
4. **„Alte Werkzeug-Ordner in Reviere verschieben“** (gleiche Ansicht): „Ordner einlesen“ zeigt je Werkzeug die Ordner ohne Revier mit einem Vorschlag (über Name und Adresse der Objekte), bitte prüfen, dann „Verschieben …“. Fotos, PDFs und Verlauf ziehen mit, nichts wird kopiert oder gelöscht; die Einträge der Objektkontrolle wandern aus der gemeinsamen Objektliste in die ihres Reviers. **Dabei bitte niemand in den drei Werkzeugen abschließen.** Ordner ohne passendes Objekt bleiben, bis sie jemand zuordnet.
5. **„Rechte prüfen“ → „Abweichungen beheben …“** (als Besitzer der Website): legt fehlende Revier-Ordner an, gibt der Revier-Gruppe und dem Vollzugriff „Bearbeiten“ auf ihren Revier-Ordnern und lässt den Rollen auf den Grundordnern der drei Werkzeuge nur noch „Lesen“ (damit sie ihre Revier-Ordner finden).
6. **Testen:** je Revier mit einem Testkonto im Werkzeug „Abgleichen“ – sichtbar sind nur die eigenen Reviere; ein neuer Eintrag hat das eigene Revier vorgewählt.

In den Werkzeugen: Ein neuer Eintrag braucht ein Revier (bei nur einem ist es vorgewählt, sonst „Revier wählen …“); bis dahin bleibt er auf dem Gerät. Nach dem ersten Ablegen ist das Revier fest – verschieben geht nur über Schritt 4. Der Kundenstamm und die Gesamt-Objektliste (nur noch Objekte ohne Revier) bleiben für alle Werkzeug-Nutzer lesbar; der Mattenwechsel wird nicht getrennt. Die Webspace-Fassungen der Werkzeuge kommen aus dem Quellen-Paket `Werkzeuge-Quellen_2026-11-06.zip` (Einzelheiten in `werkzeuge/LIESMICH.md`).

Bis alles umgestellt ist, gilt: Was eine Rolle in der App nicht sieht, bietet die App nicht an; geschützt sind die Daten aber erst durch die SharePoint-Rechte.

## 12. Routing für den Mattenwechsel: OpenRouteService oder Google (optional)

Entscheidung E8 der Geschäftsführung vom 9.11.2026, Zusatz vom selben Tag: OpenRouteService als kostenlose Wahl. Ohne Schlüssel rechnet der eingebaute Anbieter (Luftlinie, kostenlos); mit **OpenRouteService** (HeiGIT Heidelberg, auf OpenStreetMap, kostenloser Schlüssel ohne Kreditkarte) oder **Google** kommen echte Fahrzeiten und die Reihenfolge je Tour. Die Schlüssel liegen je Anbieter getrennt nur am Webspace in `privat/routing.json`; die App schickt ihre Anfragen über `routing.php` (im Paket, Hauptordner neben `ki.php`), das die Microsoft-Anmeldung prüft, die Limits je Anbieter zählt und den Schlüssel dazugibt. Er steht nie im Browser, in der App oder in SharePoint. PHP braucht dafür die Erweiterung curl (Systemcheck) und muss den Anbieter erreichen.

### A. OpenRouteService (kostenlos)

1. **Bedingungen prüfen (Geschäftsführung):** auf [openrouteservice.org](https://openrouteservice.org) die Nutzungsbedingungen und die Beschreibung des kostenlosen Plans lesen – **ist die Gratis-Nutzung für Firmen erlaubt?** Gratis-Kontingent laut Anbieter (Stand 9.11.2026, bitte dort prüfen): rund 2000 Routen, 500 Optimierungen und 1000 Adresssuchen am Tag. Dazu [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md#offen-bitte-prüfen-oder-entscheiden), Punkt 40.
2. **Kostenlos registrieren:** auf openrouteservice.org mit einer Firmen-E-Mail ein Konto anlegen (keine Kreditkarte).
3. **Schlüssel erzeugen:** im Dashboard einen Schlüssel (API-Key, kostenloser Plan „Standard“) erzeugen und kopieren. Den Schlüssel niemandem schicken und nirgends ablegen außer im nächsten Schritt.
4. **In der App** mit Vollzugriff: *Mattenservice → Matten-Tourenplanung → Mehr → „Routing“*: Anbieter **OpenRouteService** wählen, den Schlüssel unter „OpenRouteService am Webspace“ einfügen, Monats- und Tageslimit prüfen (Vorgabe 3000 bzw. 200 Anfragen – deutlich unter dem Gratis-Kontingent), „Speichern“. Danach zeigt der Dialog „eingerichtet, Schlüssel …abcd“ und die Nutzung des Monats; Kosten 0 €.
5. **Prüfen:** *Stammdaten → Systemcheck* → Abschnitt „Routing (optional)“ (OpenRouteService eingerichtet, `privat/` beschreibbar). Dann in der Tourenplanung „Vorschlag erzeugen“: an den Touren steht „Reihenfolge und Fahrzeiten: OpenRouteService“ und klein die Quellenangabe (OpenStreetMap-Mitwirkende).

Ist das Tageskontingent von OpenRouteService erschöpft, lehnt es weitere Anfragen ab (es entstehen keine Kosten); bis zum nächsten Tag rechnet der eingebaute Anbieter mit Hinweis.

### B. Google Maps Platform

1. **Google-Cloud-Projekt mit Abrechnung:** unter [console.cloud.google.com](https://console.cloud.google.com) mit einem Firmenkonto ein Projekt anlegen und ein Rechnungskonto (Kreditkarte) verbinden.
2. **APIs aktivieren:** unter *APIs und Dienste → Bibliothek* die **Routes API** und die **Geocoding API** aktivieren (sonst nichts).
3. **API-Schlüssel erstellen und beschränken:** unter *APIs und Dienste → Anmeldedaten → Anmeldedaten erstellen → API-Schlüssel*. Beim Schlüssel *API-Einschränkungen* auf genau diese zwei APIs setzen und *Anwendungseinschränkungen* auf **IP-Adressen** mit der (ausgehenden) IP-Adresse des Webspace (steht im World4You-Kundenbereich, sonst beim Support erfragen). Den Schlüssel niemandem schicken und nirgends ablegen außer in Schritt 6.
4. **Budget-Warnung:** unter *Abrechnung → Budgets und Benachrichtigungen* ein Budget (z. B. 5 €) mit E-Mail-Warnung an das Büro anlegen.
5. **Tageslimit bei Google setzen:** unter *Google Maps Platform → Quotas* für die **Routes API** ein Tageslimit setzen (Anfragen je Tag, z. B. **150**; ebenso für die Geocoding API, z. B. 100). So bleibt es sicher unter den 5000 Gratis-Anfragen im Monat (150 × 31 = 4650), und Google lehnt weitere Anfragen ab, statt sie zu verrechnen – auch wenn die Limits der App einmal falsch eingestellt wären.
6. **In der App** mit Vollzugriff: *Mattenservice → Matten-Tourenplanung → Mehr → „Routing“*: Anbieter **Google** wählen, den Schlüssel einfügen (beginnt mit `AIza`), Monats- und Tageslimit prüfen (Vorgabe 1000 bzw. 100 Anfragen an Google – so bleibt es im Gratis-Kontingent), „Speichern“. Danach zeigt der Dialog „eingerichtet, Schlüssel …abcd“, die Nutzung des Monats und grob die Kosten.
7. **Prüfen:** *Stammdaten → Systemcheck* → Abschnitt „Routing (optional)“ (Google eingerichtet, `privat/` beschreibbar). Dann in der Tourenplanung „Vorschlag erzeugen“: an den Touren steht „Reihenfolge und Fahrzeiten: Google“.

Kosten Google (Preise laut Google, Stand 9.11.2026 – bitte im Google-Konto prüfen): Compute Routes mit optimierter Reihenfolge ab 10 US-Dollar je 1000 Anfragen über 5000 Gratis-Anfragen im Monat, Geocoding 5 US-Dollar je 1000 über 10000 Gratis-Anfragen im Monat. Eine Anfrage je Tour und Vorschlag (bei verletztem Zeitfenster zwei), eine je „Fahrzeiten mit Google neu rechnen“ und je „Koordinaten suchen“; bei 2–3 Touren am Tag rund 50–150 Anfragen im Monat.

Beide Anbieter lassen sich einrichten; es rechnet der im Dialog gewählte. Ausschalten: im Dialog „Routing“ den eingebauten Anbieter wählen bzw. „Schlüssel entfernen“ (je Anbieter), oder `"googleRouting": false` in `config.production.json` (dann fehlt `routing.php` im Paket, für beide Anbieter). Vor dem Einschalten [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md#offen-bitte-prüfen-oder-entscheiden) klären: Punkt 39 (Google: Koordinaten und Adressen gehen in die USA) bzw. Punkt 40 (OpenRouteService: Koordinaten und Adressen gehen an HeiGIT in Deutschland; gewerbliche Nutzung des Gratis-Plans).

## Datenschutz und Betriebsrat

- Krankenstände sind Gesundheitsdaten. Die App speichert nur „Krankenstand von–bis“, keine Diagnosen, im eigenen Ordner `personal/`, den nur Vollzugriff öffnen darf.
- Ein elektronisches System zur Planung und Auswertung von Arbeitszeiten kann in Österreich eine **Betriebsvereinbarung** erfordern (§ 96a ArbVG), sofern es einen Betriebsrat gibt.
- Keine Alarmcodes oder Passwörter in die Objektinfo (Objekte & Leistungen) schreiben.
- **Schnee-Alarm:** `privat/wetter-alarm.json` am Webspace enthält Namen, ntfy-Themen und gegebenenfalls E-Mail-Adressen der Personen in Stufe 1 und 2 (Ordner gesperrt). Mit „SMS“ bzw. „WhatsApp von selbst“ kommen die Handynummern der Angehakten dazu; Nummer, Ort, Wetterlage und Objektnamen gehen dann an den SMS-Dienst (seven.io) bzw. an Meta (WhatsApp). Dafür die Zustimmung der Personen einholen und den Dienst im Verzeichnis der Verarbeitungen führen (Punkte 56 und 57 in [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md)). Die Push-Nachrichten gehen über den Dienst ntfy.sh: Ort, Wetterlage und die Namen der Objekte mit Winterdienst. Wer das nicht über einen fremden Dienst schicken will, betreibt einen eigenen ntfy-Server (Feld „ntfy-Server“ im Dialog). Wer in Stufe 1 steht, ist in Rufbereitschaft (§ 20a AZG): mit dem Betriebsrat bzw. schriftlich regeln.
- **Zeiterfassung (QR-Code):** ist ein Kontrollsystem. Mit Betriebsrat braucht es in der Regel eine Betriebsvereinbarung (§ 96 Abs 1 Z 3 ArbVG), ohne Betriebsrat die Zustimmung der einzelnen Personen (§ 10 AVRAG), sofern die Menschenwürde berührt ist; im Zweifel schriftlich vereinbaren. Erfasst werden nur Kommen und Gehen je Objekt (kein Ort, kein GPS, keine Fotos). Am Webspace 62 Tage, in SharePoint je Woche wie der Plan. Das gilt genauso für die **Stempeluhr am Tablet** (PIN statt eigenem Handy): in der Vereinbarung mit nennen, dass die PIN persönlich ist und niemand für andere stempelt; am Webspace liegen von den PINs nur Hashwerte.
- **Kundenbereich:** Am Webspace (`privat/kundenbereich/`) liegen je Link der Hashwert des Codes, Bezeichnung, Objekte mit Adresse, die nächsten Termine und die Nachweise als PDF, dazu die Reklamationen der Kunden mit Name, Telefon bzw. E-Mail und Foto (Foto nach der Übernahme gelöscht, erledigte Meldungen nach 180 Tagen). Namen von Mitarbeitenden nur, wenn der Leistungsnachweis so eingestellt ist. Den Kunden mit dem Link auf die Datenschutzerklärung hinweisen (Feld in den Einstellungen) und mit World4You eine Vereinbarung zur Auftragsverarbeitung haben; Einzelheiten in [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md#kundenbereich-neu).
- **Kundenzufriedenheit:** Am Webspace liegen je Runde Quartal, Zeitraum, Fragen und die Kennungen der teilnehmenden Links, dazu die Antworten (Bewertungen, Freitext, freiwillig Name, Funktion und Telefon für den Rückruf), ohne IP-Adresse; nach der Übernahme in die App nur noch der Vermerk „hat geantwortet“. Die Seite sagt Zweck und Freiwilligkeit und verlinkt die Datenschutzerklärung. E-Mail-Einladungen nur nach Klick und mit Abmeldehinweis; ob sie als Werbung gelten, ist offen (Punkt 33 in [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md)).
- **Plan am Handy:** Am Webspace liegen je Person Name, Sprache und ihre veröffentlichten Wochen (Einsätze, Adressen und Anweisungen der Objekte, Stunden, Zeitkonto), unter dem Hashwert ihres Links; die Links selbst, Lohndaten und Krankenstandsgründe nicht. Pläne älter als 8 Wochen fallen weg, entschiedene Anträge nach 120 Tagen; die Notiz einer Krankmeldung wird beim Eintragen gelöscht (das Formular bittet ohnehin, keine Diagnose zu schreiben). Push-Nachrichten (ntfy) nennen nur „Plan für KW … ist da/geändert“ bzw. die Entscheidung über einen Antrag. Wer den Link hat, sieht den Plan: deshalb „nicht weitergeben“ und bei Verlust „Neuer Link“. Die Mitarbeitenden darüber informieren (Art. 13 DSGVO), den Link freiwillig anbieten (Papier oder PDF bleibt möglich) und, falls es einen Betriebsrat gibt, in die Betriebsvereinbarung aufnehmen.
- **Google-Routing (Mattenwechsel):** An Google (Google Maps Platform, USA) gehen beim Tourvorschlag nur die Koordinaten von Betriebshof und Stopps, bei „Koordinaten suchen“ die Adresse des Objekts; keine Namen von Kunden, Personen beim Kunden oder Fahrern. Der API-Schlüssel liegt nur am Webspace (`privat/routing.json`). Vor dem Einschalten [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md#offen-bitte-prüfen-oder-entscheiden), Punkt 39.
- **OpenRouteService (Mattenwechsel):** An OpenRouteService (HeiGIT gGmbH, Heidelberg, Server in Deutschland) gehen beim Tourvorschlag die Koordinaten von Betriebshof und Stopps, Arbeitszeit und Zeitfenster je Stopp und die Arbeitszeit des Fahrers (ohne Namen), bei „Koordinaten suchen“ die Adresse des Objekts; keine Namen von Kunden, Personen beim Kunden oder Fahrern. Der Schlüssel liegt nur am Webspace (`privat/routing.json`). Vor dem Einschalten [RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md#offen-bitte-prüfen-oder-entscheiden), Punkt 40.

## Verträge online unterschreiben und VPI holen

- **Online-Unterschrift:** braucht nur den eingerichteten Kundenbereich (`kunden.php`). Im Vertrag (Fakturierung → Verträge) unter „Fassungen & Unterschrift“ → „Online unterschreiben lassen“; der Link geht wie bei der Online-Annahme der Angebote an den Kunden. Die Vorlage des Vertragsdokuments vorher rechtlich prüfen lassen ([RECHTSPRUEFUNG.md](RECHTSPRUEFUNG.md), Punkt 62).
- **VPI von Statistik Austria:** `vpi.php` liegt im Paket neben `ki.php` und holt nur die feste Open-Data-Datei des VPI 2020 (`data.statistik.gv.at`, CC BY 4.0, ohne Schlüssel, 12 Stunden im Zwischenspeicher). Der Webspace muss diese Adresse erreichen (PHP `allow_url_fopen` an; Systemcheck). Geht das nicht, die CSV-Datei bei Statistik Austria herunterladen und in der App unter „Indexzahlen“ → „CSV einlesen“ wählen.

## IT-Sicherheit: MFA, Fehlerprotokoll, Webhooks, Testbetrieb

- **Mehrstufige Anmeldung (MFA):** In Microsoft Entra ID für alle Konten erzwingen – ohne Entra ID P1 über die
  Sicherheitsstandards (Entra Admin Center → Übersicht → Eigenschaften → Sicherheitsstandards verwalten), mit P1 über
  eine Richtlinie für bedingten Zugriff „MFA für alle Benutzer“. Der Systemcheck zeigt unter „Sicherheit“, ob die eigene
  Anmeldung mit zweitem Faktor war.
- **Kopie im Gerät:** verschlüsselt die App selbst (AES-256, Schlüssel nicht auslesbar). Firmengeräte trotzdem mit
  Geräteverschlüsselung und Bildschirmsperre betreiben (z. B. über Intune).
- **Fehlerprotokoll und Webhooks:** `dienste.php` liegt im Paket. Fehler aller Geräte landen in `privat/fehler/` (nach
  6 Monaten gelöscht), Adressen und Geheimnis der Webhooks in `privat/webhooks.json`. Der Ordner `privat/` muss
  beschreibbar und von außen gesperrt sein (prüft der Systemcheck). Webhook-Ziele legt der Vollzugriff unter
  Automatisierungen → Webhooks an; Empfänger prüfen den Kopf `X-Cleanos-Signatur` (HMAC-SHA256 des Inhalts).
- **Schnittstellen:** `api.php` liegt im Paket. Unter Einstellungen → Schnittstellen verbindet der Vollzugriff KI, Google
  Maps, OpenRouteService und SMS und legt je Programm (z. B. Homepage) einen Schlüssel mit Rechten an. Gespeichert wird nur
  der Hashwert (`privat/api.json`), Kopie und Eingang liegen in `privat/api/`. Anleitung für die andere Seite: Knopf
  „Anleitung“ beim Programm oder PLATTFORM.md. Ein Programm, das Mitarbeitende oder den Dienstplan liest, bekommt
  personenbezogene Daten: vorher Rechtsprüfung Punkt 65 klären.
- **Testbetrieb:** Systemcheck → „Testbetrieb starten“ oder die Adresse mit `?testbetrieb=1` öffnen. Die App arbeitet
  dann im Ordner `Plattform-Test` (beim ersten Mal mit Beispieldaten), E-Mails und Termine werden nur simuliert, die
  Seiten am Webspace und Webhooks sind gesperrt. In SharePoint brauchen die Testpersonen Bearbeiten-Rechte auf diesen
  Ordner. Beenden über die Leiste oben oder `?testbetrieb=0`.
- **Datensicherung:** monatlich herunterladen, vierteljährlich eine ZIP-Datei unter „Sicherung prüfen“ wählen
  (Wiederherstellungstest).
- **Datenschutz:** System → Datenschutz zeigt Löschfristen, erstellt die Auskunft je Person und das Verzeichnis der
  Verarbeitungstätigkeiten als Grundlage.
- **Quellcode:** Das GitHub-Repository sollte privat sein (Einstellungen → General → Danger Zone → Change visibility).

## Mehrere Firmen (Mandanten)

Eine Installation kann mehrere Firmen getrennt führen (z. B. Cleanos und eine Tochterfirma). In `config.production.json`:

```json
"mandanten": [
  { "id": "haupt", "name": "Cleanos", "folder": "Plattform" },
  { "id": "sued", "name": "Cleanos Süd GmbH", "folder": "Mandanten/Sued", "access": { "planners": ["buero-sued@cleanos.at"] } }
]
```

- Jeder Mandant hat seinen eigenen Ordner in der Bibliothek; Rechte in SharePoint je Ordner vergeben (wie beim
  bisherigen Ordner). `access` je Mandant ersetzt die Rollen aus `config.access` (ohne Angabe gelten diese).
- Beim ersten Start fragt die App „Firma wählen“, danach merkt sie sich die Wahl. Wechseln: Menü „⋯“ → Konto →
  „Mandant wechseln“. Direkt-Link: `https://app.cleanos.at/?mandant=sued`.
- Jeder Mandant hat eine eigene Kopie im Gerät; der Mandant im bisherigen Ordner behält den bisherigen Speicher.
- Testbetrieb im Mandanten nutzt `<Ordner>-Test` (z. B. `Mandanten/Sued-Test`).
- Kundenbereich, Plan am Handy, Fahrerseite und Schnee-Alarm am Webspace gibt es je Installation einmal; sie gehören
  dem Mandanten im bisherigen Ordner. Für die anderen sind sie gesperrt (sonst überschriebe einer die Einrichtung des
  anderen). KI-Assistent, Routing und Webhooks prüfen die Rollen aus `config.access`: Personen eines Mandanten mit
  eigenem `access` dort zusätzlich eintragen. Webhooks tragen den Namen des Mandanten im Feld `mandant`.
- Für den Verkauf an andere Firmen: je Firma eine eigene Installation (eigene App-Registrierung in deren Entra ID,
  eigene SharePoint-Website, eigener Webspace-Ordner mit eigenem `privat/`). So bleiben Anmeldung, Daten und Schlüssel
  vollständig getrennt; die Mandanten oben sind nur für Firmen im selben Microsoft-365-Tenant gedacht.
