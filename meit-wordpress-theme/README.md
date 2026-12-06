# ME-IT WordPress-Theme (www.meit.at)

Eigenes WordPress-Theme mit **Baukasten** für **www.meit.at**. Es ersetzt Colibri WP und den Colibri Page Builder Pro.
Seit Version 2.0 mit **Motion 2.0**: große Schrift, Wort-Animationen, weiches Scrollen, Laufschrift, Statements, die sich
beim Scrollen füllen, Horizontal-Reihen und Stapel-Karten – inspiriert von modernen Agentur-Websites, voll responsiv und schnell.

Alle bisherigen Seiten sind mit **denselben Adressen (Slugs)** neu aufgebaut. Dazu kommen die neue Angebotsseite
**EDR, MDR & SOC** (`/edr-mdr-soc/`), der interaktive **IT-Sicherheits-Check** (`/it-sicherheitscheck/`), die von der bisherigen
Website übernommenen Seiten **Hardware-Verkauf** (`/hardware-verkauf/`) und **IT-Risikoanalyse** (`/it-risikoanalyse-fuer-unternehmen/`), ein optionaler
**KI-Assistent** (Chat mit Claude), ein **Rückruf-Service**, optimierte Bilder mit Alt-Texten und ein Impressum-Entwurf nach
österreichischem Recht. Seit 2.2 außerdem: **IT-Notfall-Seite** (`/it-notfall/`), **Schnellsuche** (Strg+K) und ein
**IT-Ratgeber** (`/ratgeber/`) mit drei Fachartikeln. Seit 2.3: überall das **Original-Logo**, eine helle, schwebende
Kopfleiste im ME-IT-Design und ein eigener Menüpunkt **„ME-IT Baukasten“** im WordPress-Admin. Seit 2.4: **Bearbeiten direkt
auf der Website** (wie bei Elementor) und **Seitenvorlagen** für neue Leistungs-, Branchen- und Aktionsseiten. Seit 2.5:
**IT-Lexikon** (`/it-lexikon/`) mit inzwischen 48 Fachbegriffen, die auch direkt im Text erklärt werden, und ein interaktiver
**Ausfallkosten-Rechner** auf der Startseite und der Seite IT-Risikoanalyse. Seit 2.6: ein interaktiver **Phishing-Test**
(`/phishing-test/`), ein **Passwort-Check mit Passphrasen-Generator** (`/passwort-check/`) und die Übersichtsseite
**„IT-Sicherheit selbst testen“** (`/it-sicherheit-testen/`) mit allen kostenlosen Tools. Seit 2.7: der **NIS2-Check**
(`/nis2-check/`) – in zwei Minuten sehen, ob ein Betrieb unter das österreichische NISG 2026 fällt und was bis wann zu tun ist.
Seit 2.8: der **helle Farbstil** – Weiß und ME-IT-Türkis wie auf der bisherigen meit.at, freundlicher und heller. Der dunkle
„Cyber-Look“ bleibt im Customizer wählbar. Seit 2.8.1 hat jede Security- und Tool-Seite eine **eigene Grafik im Seitenkopf**, seit 2.9 auch **Über uns**
(Visitenkarte mit Foto) und **Kontakt** (Wochenplan mit Live-Status). Neu in 2.17: der **Backup-Check** (`/backup-check/`) –
übersteht die Datensicherung einen Verschlüsselungstrojaner, einen Brand oder einen Defekt, und wie lange dauert das Zurückholen? 2.18
ist ein Feinschliff für Suchmaschinen, KI-Suche und Tempo: Lighthouse 96–97 bei Leistung und 100 bei Barrierefreiheit,
Best Practices und SEO. Neu in 2.19: das **Sicherheitsprofil** – auf Wunsch sammelt der Browser die Ergebnisse aller
Selbsttests an einem Ort, mit Gesamtbild, nächsten Schritten, PDF und „Mit ME-IT besprechen“; an uns wird dabei nichts übertragen.
Neu in 2.20: mehr Bewegung, die etwas erklärt – die **Scroll-Story** auf der EDR/MDR/SOC-Seite (eine Nacht-Konsole zeigt
Schritt für Schritt, was bei einem Angriff um 2 Uhr nachts passiert), der **Flug durch den ME-IT-Ring** im Seitenkopf und
feine Maus-Effekte an Knöpfen und Karten.
Neu in 2.21: die **Werkzeug-Vitrine** auf der Startseite (alle kostenlosen Selbsttests als Kacheln mit kleinen, laufenden
Vorschauen), ein **Seitenwechsel als Kreis**, der sich vom angeklickten Link aus öffnet, und ein **schnellerer Start**: Effekte,
Chat, Suche und Lexikon laden erst nach dem ersten Bild der Seite.
Neu in 2.22: Jede **Leistungsseite** hat jetzt ihr **eigenes Bewegungselement** – eine Grafik, die in vier Schritten zeigt,
wie wir arbeiten (vom Plan zum fertigen Netz, drei Server werden zu einer Maschine, die Firewall filtert Schadsoftware aus …) –
und darunter **passende Selbsttests**. Die Seite „IT-Sicherheit selbst testen“ zeigt alle Werkzeuge als Vitrine mit Live-Vorschauen.

- **Ordner:** [`meit/`](meit/) – das Theme selbst
- **Zum Hochladen:** `meit.zip` (wird mit `./build-zip.sh` aus dem Ordner erzeugt)

## Was drin ist

| Bereich | Umsetzung |
|---|---|
| Baukasten (wie Elementor/Wix, aber nativ in WordPress) | An jedem Block in der Seitenleiste **„ME-IT: Animation & Sichtbarkeit“**: von unten, Zoom-in, Einblenden, von links/rechts, Zoom beim Scrollen, Parallax, Verzögerung, „nur Desktop“ / „nur Handy“. Karten haben eine **Symbol-Auswahl** mit Vorschau. Eigene Blöcke in der Kategorie **„ME-IT Baukasten“**: Ansprechpartner (Foto + Kontakt), Kontaktkarte, Anfrage-Assistent (Kontaktformular in drei Schritten), Google-Bewertungen, Impressum-Angaben. **14 fertige Vorlagen** (Leistungs-Karten, Zoom-Statement, Kennzahlen, Ablauf, FAQ, Kurz gesagt, Tipp, Referenzen …). **Markenfarben** im Customizer. |
| Neu in 2.22 | **Szene je Leistung** (Block **„Szene (animierte Grafik in Schritten)“**): Jede der 14 Leistungsseiten bekommt direkt nach der Einleitung eine eigene Grafik, die sich in vier Schritten aufbaut – links die Bühne, rechts die Schritte mit Titel und kurzem Text. Beispiele: *Netzwerk & WLAN* (Planen → Aufbauen → Netze trennen → Überwachen), *Virtualisierung* (drei Server ziehen auf eine Maschine um), *Firewall* (Grenze ziehen → Schadsoftware ausfiltern → VPN fürs Homeoffice → jedes Gerät geschützt), *Cloud Backup* (automatisch sichern → Kopie vor Ort → Kopie außer Haus → Wiederherstellung testen), *VoIP* (ein Anruf klingelt am Tischtelefon, am PC und am Handy), *IT-Risikoanalyse* (vier Bereiche werden bewertet, daraus wird eine Reihenfolge). Die Schritte laufen von selbst, solange die Szene im Bild ist; ein Fortschrittsbalken zeigt, wann es weitergeht. Klick auf einen Schritt springt hin und hält an, Knopf rechts unten auf der Bühne hält an bzw. setzt fort; im Hintergrund-Tab und bei Tastatur-Fokus pausiert sie. Ohne Animationen (oder mit „Animationen aus“) steht die Grafik im Endzustand und die Schritte sind eine normale, nummerierte Liste – für Google und Screenreader immer voller Text, die Grafik selbst ist Deko. Im Editor: Szene auswählen (14 Stück), Dachzeile, Überschrift und Schritte („Titel \| Text“ je Zeile) änderbar · **Passende Selbsttests auf jeder Leistungsseite** (vor den Fragen): zwei bis drei Werkzeug-Kacheln mit Live-Vorschau, die zum Thema passen – auf *Firewall* Sicherheits-, Website-Check und Phishing-Test, auf *Virtualisierung* Support-Ende-Check, Backup-Check und Ausfallkosten-Rechner usw.; ebenso auf *Leistungen*, *Privatkunden* und *Ordinationen*. Im Block „Werkzeug-Vitrine“ neu: **„Nur diese Werkzeuge“** (z. B. `check,eol,cost`) und **Anordnung „Reihe“** · **Seite „IT-Sicherheit selbst testen“** zeigt alle Werkzeuge als Vitrine mit Live-Vorschauen (statt der einfachen Kartenliste), inklusive IT-Notfall-Kachel · **Behoben**: Im Editor fehlte der Werkzeug-Vitrine (seit 2.21) das eigene Stylesheet, die Vorschau sah ungestaltet aus – jetzt erscheinen Vitrine und Szene im Editor so wie auf der Website |
| Neu in 2.21 | **Werkzeug-Vitrine** (Block **„Werkzeug-Vitrine (alle Selbsttests)“**, auf der Startseite vor „So starten wir“): alle kostenlosen Selbsttests als Kacheln – IT-Sicherheits-Check groß, dazu E-Mail-, Website-, Phishing-, NIS2-, Backup-, Passwort- und Support-Ende-Check, Ausfallkosten-Rechner, IT-Lexikon und Sicherheitsprofil. Jede Kachel zeigt eine kleine **Vorschau, die läuft**, solange die Vitrine im Bild ist (Punkte-Ring zählt, SPF/DKIM/DMARC werden abgehakt, Warnzeichen in der Phishing-Mail leuchten auf, 3-2-1-1-0 tippt sich ein …). Am Computer folgt eine **Lichtkante** der Maus über alle Kacheln. Dachzeile, Überschrift, Einleitung und Knopf im Block änderbar; Kacheln, deren Seite (noch) fehlt, werden ausgelassen. Ohne Animationen stehen die Vorschauen ruhig im Endzustand; die Vorschauen sind reine Deko und für Screenreader ausgeblendet · **Seitenwechsel als Kreis**: Beim Klick auf einen Link öffnet sich die neue Seite als Kreis genau von der Stelle aus, an der geklickt wurde; die alte Seite tritt leicht zurück, die Kopfzeile bleibt stehen. Mit „Zurück“ gleitet die Seite seitlich herein (moderne Chrome-/Edge-/Safari-Versionen; andere Browser wechseln wie gewohnt ohne Übergang) · **Schneller Start**: Die Effekte starten erst nach dem ersten Bild der Seite; KI-Chat, Schnellsuche und Lexikon-Erklärungen laden, sobald der Browser Luft hat oder jemand tippt, scrollt oder klickt – ein früher Klick auf „Chat“ oder Strg+K geht dabei nicht verloren · **Zwei Fehler behoben**: Die Wischleiste („Für wen wir arbeiten“) löste auf langsamen Handys eine große Layout-Verschiebung aus (CLS um 0,86, schlecht für Google) – jetzt 0. Und nach „Zurück“ springt die Startseite sofort an die alte Stelle, statt sichtbar von oben dorthin zu rollen |
| Neu in 2.20 | **Scroll-Story** (Block **„Scroll-Story (Grafik bleibt stehen)“**, auf der Seite EDR, MDR & SOC im Abschnitt „Im Ernstfall“): Links bleibt eine Grafik stehen – eine dunkle **Nacht-Konsole** mit Laptop, Server, PC, Backup und dem SOC –, rechts ziehen die Schritte vorbei. Je nach Schritt zeigt die Grafik, was gerade passiert: Alarm vom Laptop, Prüfung durch die Analysten, **Isolieren** (Verbindungen gekappt), Bereinigen und Wiederherstellen aus dem Backup, Bericht. Dazu Zähler „2/5“, Schritt-Titel und Fortschrittsbalken. Text der Schritte im Block frei änderbar (eine Zeile pro Schritt: „Titel | Text“, bis 8 Schritte), ebenso Dachzeile, Überschrift, Einleitung und Hinweis. Ohne JavaScript, mit „Bewegung reduzieren“ oder ausgeschalteten Animationen stehen alle Schritte gut lesbar untereinander; gedruckt wird nur der Text. Auf dem Handy steht die Grafik kompakt oben, die Schritte laufen darunter · **Flug durch den ME-IT-Ring**: Beim Scrollen aus dem Seitenkopf gleiten Text und Grafik nach oben weg, der Logo-Ring im Hintergrund wächst und dreht sich (Startseite und Seiten mit Standard-Seitenkopf; die Security-Seitenköpfe bewegen Text und Grafik mit) · **Knopf-Texte rollen** beim Überfahren mit der Maus nach oben und kommen von unten neu herein (Screenreader lesen den Text weiterhin genau einmal) · **Karten neigen sich** leicht in 3D zur Maus – Karten mit „Mehr erfahren“-Link und die Ratgeber-Karten · **Feinschliff**: Seitenköpfe mit sehr langen Wörtern („Unternehmenssicherheit“) setzen den Titel etwas kleiner, statt das Wort zu trennen. Alle neuen Effekte laufen nur mit eingeschalteten Animationen und ohne „Bewegung reduzieren“; Maus-Effekte nur am Computer |
| Neu in 2.19 | **Sicherheitsprofil** (Block **„Sicherheitsprofil (alle Tests)“**, auf der Seite „IT-Sicherheit selbst testen“ unter `#sicherheitsprofil`): Am Ende jedes Selbsttests – IT-Sicherheits-Check, Backup-Check, Support-Ende-Check, E-Mail-Check, Website-Check, Phishing-Test, NIS2-Check – erscheint **„Ergebnis merken?“**. Erst nach diesem Klick merkt sich der Browser das Ergebnis (localStorage), danach auch die weiteren Tests, bis das Profil gelöscht wird. Das Profil zeigt **Gesamtbild mit Ring** („3 von 7 Tests“, „Hier sollten Sie bald handeln“ …), eine **Kachel pro Test** (Stufe, Ergebnis, Datum, Hinweis bei Ergebnissen älter als ein halbes Jahr, Link zum Wiederholen oder Starten) und **„Ihre nächsten Schritte“** – bis zu 8 Maßnahmen, abwechselnd aus allen Tests, die dringendsten zuerst. Knöpfe: **„Ergebnis mit ME-IT besprechen“** (öffnet die Anfrage mit Thema IT-Sicherheit und schon ausgefüllter Zusammenfassung – gesendet wird erst, wenn der Besucher das Formular abschickt), **„Drucken oder als PDF sichern“** (nur das Profil, mit Datum) und **„Profil löschen“** (mit Rückfrage). An unseren Server geht nichts · **Qualitätsprüfung**: alle Scroll-Zustände von 47 Seiten per Pixel-Vergleich auf Kontrast geprüft (Desktop 112 Zustände/2.248 Textstellen, Handy 128/1.984) – ohne Befund · **Behoben**: auf dem Handy wurde das Ergebnis des IT-Sicherheits-Checks rechts abgeschnitten (lange Links in den Empfehlungen) und im Seitenkopf von „Securepoint Firewall & Unternehmenssicherheit“ das letzte „t“ – sehr lange Wörter in Seitenköpfen passen jetzt auch auf schmalen Handys |
| Neu in 2.18 | **SEO, KI-Suche (GEO) und Tempo**: `llms.txt` hat jetzt eigene Abschnitte **„Kostenlose Selbsttests und Werkzeuge“** (alle Checks plus Sicherheitswarnungen) und **„Wissen“** (IT-Lexikon, Ratgeber) – KI-Suchmaschinen finden die Tools so direkt · Jede Tool-Seite beschreibt sich in den strukturierten Daten als **kostenlose Web-Anwendung** (`WebApplication`, Preis 0 €, ohne Anmeldung), die Übersicht „IT-Sicherheit selbst testen“ als **Liste aller Tools** (`ItemList`) · Brotkrumen ordnen alle Tools unter „IT-Sicherheit selbst testen“ ein · IT-Lexikon mit klarerem Seitentitel („IT-Lexikon: Sicherheit, Backup & Netzwerk erklärt“) · **Tempo**: Bilder im Seiteninhalt laden erst beim Hinscrollen (das Kopfbild bleibt sofort da), das Lexikon-Stylesheet lädt auf Seiten ohne Lexikon nicht mehr blockierend – Startseite 93 → 96 Punkte · **Design**: hervorgehobene Wörter in den Scroll-Statements („Wir schon.“) sind auf Türkis jetzt dunkel auf hellem Leuchtstift-Strich statt fast unsichtbar; Kleinüberschrift und Strich darüber ebenfalls gut lesbar; die gepinnten Statements sind etwas kürzer, der Text füllt sich trotzdem vollständig |
| Neu in 2.17.1 | **Spam-Schutz auch für den KI-Chat**: Mit eingerichtetem Cloudflare Turnstile prüft der Chat **einmal beim Beginn eines Gesprächs**, ob ein Mensch schreibt – meist unsichtbar, während der Assistent „schreibt“. Erst danach gibt es ein Gesprächs-Token (gilt 2 Stunden); ohne bestandene Prüfung erreicht keine Frage die Claude-API – Bots verbrauchen so kein API-Guthaben. Läuft ein Gespräch ab, prüft der Browser von selbst neu und schickt die Frage nach. Neue Spalte **„Abgewehrt (Turnstile)“** in der Verbrauchstabelle unter Einstellungen → KI-Assistent · Hinweis „Spam-Schutz durch Cloudflare Turnstile“ unter der Chat-Einwilligung · Datenschutz-Baustein nennt den Chat mit |
| Neu in 2.17 | **Backup-Check** (Block + Seite `/backup-check/`): Besucher haken an, wo ihre Sicherungen liegen – USB-Festplatte, Wechsel-Festplatten, Festplatte außer Haus, NAS im Büro, zweiter Standort, Cloud-Backup, Cloud-Backup mit Löschschutz, Bänder; dazu OneDrive/Dropbox, gespiegelte Festplatten (RAID) und „noch keine Sicherung“, die ausdrücklich **nicht als Backup zählen** – und beantworten fünf kurze Fragen (wie oft, wie weit zurück, letzter Wiederherstellungs-Test, Fehlermeldungen, Microsoft 365). Zwei Schieberegler für Datenmenge und Internetleitung. Ergebnis sofort und live: die **3-2-1-1-0-Regel als fünf Ziffern** mit Haken, Warnung oder Kreuz · Einstufung (Gut aufgestellt / Gute Basis, aber Lücken / Hohes Risiko) · **maximaler Datenverlust** und **Dauer bis alles zurück ist** · **vier Ernstfälle** (Server oder Festplatte fällt aus, Verschlüsselungstrojaner, Brand/Wasser/Einbruch, Fehler erst nach 3 Wochen bemerkt) mit „übersteht es“, „Glückssache“ oder „Daten weg“ · **Balken mit der Wiederherstellungszeit** je Speicherort · konkrete **Empfehlungen** mit Links auf Cloud Backup, Windows Server & Office 365 und IT-Notfall · „Link zum Ergebnis kopieren“ (Angaben stehen nur im Link) · **Tabelle** „Wie lange dauert das Zurückholen?“ (100 GB bis 5 TB) · läuft komplett im Browser, nichts wird gespeichert, ohne JavaScript erscheinen Regel und Tabelle · Neue **Kopf-Grafik** · Menüpunkt unter IT-Sicherheit, Fußmenü, Lexikon-Begriff **Air Gap**, neue FAQ auf Cloud Backup, Link im Ratgeber-Artikel zur 3-2-1-Regel |
| Neu in 2.16 | **Aktuelle Sicherheitswarnungen live** (Block + Seite `/sicherheitswarnungen/`): Die Website holt die Meldungen von **CERT.at** (Feeds „Warnungen“ und „Aktuelles“) etwa **stündlich im Hintergrund** ab, wertet sie aus und zeigt sie eingeordnet: **„Wird bereits ausgenutzt“**, **CVSS-Wert mit Stufe** (kritisch/hoch/mittel), **„Update verfügbar“**, betroffenes Produkt und Versionen, kurzer Anriss, CVE-Nummern, „Neu“ in den ersten 7 Tagen · **Lagebild** der letzten 90 Tage (Anzahl Warnungen, davon aktiv ausgenutzt, höchster CVSS-Wert, letzte Warnung) · **Themen-Filter** (Microsoft & Windows, Firewall & Fernzugang, Server & Web, Virtualisierung & Backup, Router & Netzwerk, Betrug & Phishing, Browser & Programme) · Kasten „Prüfung anfragen“ · **Kompakte Variante** mit den drei neuesten Meldungen, jetzt auch auf der Seite **EDR, MDR & SOC** · Neue **Kopf-Grafik mit den echten drei neuesten Warnungen** · Besucher laden nichts von cert.at nach; fällt CERT.at aus, bleibt die letzte Liste stehen · Menüpunkt unter IT-Sicherheit, Fußmenü, Lexikon-Begriffe **CVE und CVSS** |
| Neu in 2.15 | **Support-Ende-Check** (Block + Seite `/support-ende-check/`): Besucher haken an, was in ihrem Betrieb läuft – Windows 7 bis Windows 11 (pro Version), Windows Server 2008 bis 2025, Office 2013 bis 2024 und Microsoft 365 Apps, Exchange, SharePoint, SQL Server und VMware ESXi (32 Produkte) – und sehen sofort, ob es noch **Sicherheitsupdates** gibt: Gesamturteil, Zähler (ohne Updates / bald fällig / versorgt), ein **animierter Zeitstrahl** mit Heute-Linie und bezahlten Zusatz-Updates (ESU) als Schraffur, pro Produkt eine Karte mit Datum, „vor/in … Monaten“, **was zu tun ist** und dem Link zur passenden Leistungsseite · **Termine als Kalender-Datei** (.ics mit Erinnerung 90 und 14 Tage vorher), **Link zum Ergebnis kopieren** (Auswahl steht im Link, z. B. für Kollegen) und eine aufklappbare Tabelle mit allen Terminen · Status rechnet sich mit dem Datum selbst weiter, läuft komplett im Browser, **nichts wird übertragen oder gespeichert**, ohne JavaScript bleibt die Tabelle · Termine Stand Dezember 2026, abgeglichen mit Microsoft Lifecycle und Windows Release Health · Neue Kopf-Grafik, Menüpunkt unter IT-Infrastruktur, Kachel auf „Kostenlose Sicherheits-Tools“, Eintrag im Fußmenü, neue FAQ auf „Windows Server & Microsoft 365“, Lexikon-Begriffe **Support-Ende und ESU** |
| Neu in 2.14 | **Website-Sicherheits-Check** (Block + Seite `/website-check/`): Besucher geben die Adresse ihrer Firmenwebsite ein und sehen in Sekunden, ob sie sauber abgesichert ist. Geprüft wird nur, was jeder Browser beim Besuch sieht: **HTTPS und Zertifikat** (abgelaufen, falscher Name, selbst ausgestellt, Kette, Restlaufzeit, alte TLS-Versionen, Hinweis auf die kürzeren Laufzeiten ab 2026), **Weiterleitung** von http:// auf https:// (mit Hinweis auf 302 statt 301), **HSTS**, die fünf wichtigsten **Schutz-Header** (X-Content-Type-Options, Schutz vor Einbetten, Referrer-Policy, Content-Security-Policy, Permissions-Policy), **sichtbare Versionen** von PHP und Webserver (mit Abgleich, ob die PHP-Version noch Sicherheitsupdates bekommt), unverschlüsselt nachgeladene Inhalte, Formulare an http://, Cookies ohne Secure-Kennzeichen und **security.txt** · Ergebnis mit Ampel und Siegel, jede Zeile in einfachen Worten erklärt, mit den **passenden Zeilen für Apache und nginx zum Kopieren** · Die Prüfung läuft am Server, ruft nur die Startseite und security.txt ab, probiert **keine Lücken aus und speichert nichts**; interne Adressen (192.168.x.x, localhost …) werden abgelehnt, pro Besucher höchstens 10 Prüfungen pro Stunde · Funktioniert auch ohne JavaScript · Neue Kopf-Grafik, Kachel auf „Kostenlose Sicherheits-Tools“, Eintrag im Fußmenü, Lexikon-Begriffe **HTTPS und HSTS**, Absatz in der Datenschutzerklärung · Der E-Mail-Check nutzt jetzt dieselbe Ergebnis-Darstellung |
| Neu in 2.13 | **E-Mail-Sicherheits-Check** (Block + Seite `/e-mail-check/`): Besucher geben ihre Domain oder Mailadresse ein und sehen in Sekunden, ob **SPF, DKIM und DMARC** passen – also ob Betrüger glaubwürdige Mails in ihrem Namen verschicken könnten. Geprüft werden nur öffentliche DNS-Einträge: MX, SPF samt allen eingebundenen Diensten (mit Zählung der **höchstens 10 DNS-Abfragen**, doppelten Einträgen, Schleifen, „ptr“), DKIM unter den gängigen Selektoren (Microsoft 365, Google, IONOS, Mailchimp …, eigener Selektor eintragbar, Schlüssellänge unter 2048 Bit wird angemerkt), DMARC samt Erbe von der Hauptdomain, Berichtsadresse und „sp=none“, dazu MTA-STS und TLS-Berichte · Ergebnis mit Ampel und Siegel, jede Zeile **in einfachen Worten erklärt** und mit dem **passenden DNS-Eintrag zum Kopieren** (Name, Typ, Wert) · Domains, die gar keine Mails verschicken, bekommen die richtige Empfehlung („v=spf1 -all“, „p=reject“) · Die Prüfung läuft am Server; es wird **keine Mail verschickt und nichts gespeichert**, pro Besucher höchstens 20 Prüfungen pro Stunde · Funktioniert auch ohne JavaScript · Neue Kopf-Grafik, Menüpunkt mit „Neu“, Kachel auf „Kostenlose Sicherheits-Tools“, Lexikon-Begriffe **SPF, DKIM, DMARC**, Absatz in der Datenschutzerklärung · Behoben: Das Mega-Menü „Firmenkunden“ war auf Laptops mit wenig Bildhöhe unten abgeschnitten – es wird jetzt kompakter und lässt sich bei Bedarf scrollen |
| Neu in 2.12 | **Foto-Kopf für eigene Fotos**: Unter „Grafik im Seitenkopf (rechts)“ gibt es **„Foto frei zeigen“** – dann steht kein Symbol über dem Beitragsbild, das Foto bleibt rechts klar sichtbar (links bleibt es hell für die Schrift), am Handy erscheint es als ganzer Bildstreifen unter dem Text. Ohne diese Auswahl ändert sich nichts · Kleinigkeit behoben: Bilder mit dem Effekt „Enthüllen mit Maske“ ragten am Handy vor dem Einblenden ein paar Pixel über den Rand (Seite ließ sich minimal seitlich wischen) · 2.12.1: Die in 2.12.0 eingebauten Switch-Fotos sind wieder entfernt – „Netzwerk & WLAN“ und die Startseite zeigen die bisherigen Bilder |
| Neu in 2.11 | **Spam-Schutz mit Cloudflare Turnstile** für den Anfrage-Assistenten und das Rückruf-Formular – ohne Bilderrätsel: Cloudflare prüft unauffällig, ob ein Mensch das Formular abschickt; nur wenn Cloudflare unsicher ist, erscheint ein Kästchen „Bestätigen Sie, dass Sie ein Mensch sind“ direkt im Formular · Das Cloudflare-Skript lädt **erst, wenn jemand das Formular benutzt** – beim normalen Surfen gibt es keine Verbindung zu Cloudflare, die Seiten bleiben gleich schnell · Jede Anfrage wird am Server bei Cloudflare gegengeprüft (nicht nur im Browser); Bots ohne gültige Prüfung werden abgewiesen, es kommt keine Mail · Geht etwas schief, gibt es klare Hinweise: Prüfung nicht bestanden → Seite neu laden oder anrufen; Skript von einem Werbeblocker gesperrt → Hinweis plus „Anfrage mit Ihrem E-Mail-Programm senden“ · **Es geht keine Kundenanfrage verloren**: Ist Cloudflare gerade nicht erreichbar oder der Geheimschlüssel falsch, wird die Anfrage trotzdem zugestellt (Lockfeld, Zeitfalle und Tageslimit bleiben aktiv) und die Mail trägt einen Hinweis; bei falschem Schlüssel erscheint zusätzlich eine Warnung im WordPress-Admin · In jeder Mail steht, ob die Prüfung bestanden wurde · **Einschalten**: Customizer → **„ME-IT Spam-Schutz (Cloudflare)“**, zwei Schlüssel eintragen (siehe „Cloudflare Turnstile einrichten“ unten); ohne Schlüssel ist alles wie bisher · **Website hinter Cloudflare** (orange Wolke): Das Theme erkennt die echte Besucher-IP automatisch – sonst würden die Limits pro Besucher alle Besucher gemeinsam treffen. Der Cloudflare-Kopf wird nur akzeptiert, wenn die Verbindung wirklich aus einem Cloudflare-Netz kommt (nicht fälschbar) · **Datenschutz-Baustein**: Absatz zu Cloudflare Turnstile (erscheint nur bei eingeschaltetem Schutz) und im Absatz zum Anfrage-Assistenten die genaue Formulierung zur IP-Zählung (Prüfsumme, nach einem Tag gelöscht) |
| Neu in 2.10 | **Anfrage-Assistent** – das Kontaktformular ist jetzt eingebaut, **ohne Plugin**. Statt eines langen Formulars führen drei kurze Schritte durch die Anfrage: **1. Thema** (Kacheln, Mehrfachauswahl: Störung, neue Geräte, Netzwerk, Server & Microsoft 365, Backup, Cyber Security, Beratung, Etwas anderes) · **2. Situation** (Firma, Ordination oder privat, Anzahl Arbeitsplätze, wie dringend, kurze Beschreibung) · **3. Kontakt** (Name, Firma, E-Mail, Telefon, Rückmeldung per Anruf oder E-Mail). Bei **„Heute noch“** erscheint sofort ein Hinweis mit Telefonnummer, Live-Status („Jetzt erreichbar · bis 16:30 Uhr“) und Fernwartungs-Link, und „Rückruf“ ist vorausgewählt · Das Thema ist schon **passend vorausgewählt**, je nachdem, von welcher Seite jemand kommt (z. B. von „IT für Ordinationen“ → Beratung + Ordination), oder über einen Link mit `?thema=security` · Die Anfrage kommt als **übersichtliche E-Mail** an die Firmenadresse, Betreff z. B. „[Dringend] Anfrage: Backup & Datensicherung – Muster Bau GmbH“; „Antworten“ geht direkt an den Kunden. Auf der Website wird nichts gespeichert · Danach eine **Bestätigung mit Zusammenfassung** („Danke, Erika! … Wir rufen Sie innerhalb der Öffnungszeiten unter … zurück.“) · **Spam-Schutz ohne Captcha**: unsichtbares Lockfeld, Zeitfalle, höchstens 10 Anfragen pro Tag und Anschluss (gezählt wird nur eine Prüfsumme der IP-Adresse, nach einem Tag gelöscht) und 40 pro Stunde insgesamt · Fehlerhinweise direkt am Feld, Fortschritt wird vorgelesen, komplett per Tastatur bedienbar (Enter = weiter), am Handy große Kacheln · **Funktioniert auch ohne JavaScript** (dann alle Schritte untereinander) · Im Baukasten als Block **„Anfrage-Assistent“** mit eigener Überschrift, Einleitung und festem Thema – z. B. „Angebot anfragen“ mit Thema „Beratung“ auf einer Aktionsseite · Der bisherige Block „Kontaktformular“ und `[meit_formular]` zeigen automatisch den Assistenten. Wer Contact Form 7 weiter nutzen will: Customizer → „ME-IT SEO & Effekte“ → **Kontaktformular** → „Contact Form 7“ · Baustein **Datenschutzerklärung** um den Absatz „Kontaktformular (Anfrage-Assistent)“ ergänzt · Kleinigkeit: Der Live-Status in der Kontaktkarte war im dunklen Stil dunkel auf dunkel – jetzt lesbar |
| Neu in 2.9.2 | **Profi-Prüflauf** über alle 37 Seiten, am Handy (390 px) und am Computer (1440 px), jeweils bis ganz nach unten gescrollt: Kontrast jedes Textes, unsichtbar gebliebene Inhalte, Tippflächen, seitliches Scrollen, JavaScript-Fehler · **Druckansicht**: „Drucken“ liefert eine saubere Schwarz-Weiß-Fassung mit Logo und Kontaktzeile oben, ohne Menü, Knöpfe und Effekte; alle Inhalte sind sichtbar (Aufklapper offen, alle Tabs untereinander, Bilder geladen), Karten werden nicht über Seiten getrennt, Links auf fremde Seiten (Quellen, Behörden) zeigen ihre Adresse – die **Abhaklisten der IT-Notfall-Seite** werden zu Kästchen zum Abhaken mit dem Stift. Die Druck-Datei lädt nur beim Drucken und bremst die Seite nicht · **IT-Lexikon am Handy**: Begriffsliste und A–Z-Leiste blieben am Handy unsichtbar, weil sehr lange Blöcke nie „zu 8 % im Bild“ waren – lange Blöcke werden jetzt eingeblendet, sobald ein ordentliches Stück davon zu sehen ist · **Lesbarkeit**: Türkis als Schriftfarbe im hellen Stil etwas dunkler (`#00727d`), damit Zwischentitel, Quellenangaben und kleine Links auch auf den helltürkisen Flächen den WCAG-Wert 4,5 : 1 erreichen · **Ratgeber-Artikel**: Autor, Datum und Lesezeit im Artikelkopf waren im hellen Stil weiß auf hellem Grund und kaum zu sehen – jetzt dunkel und gut lesbar · Nummern-Punkte im Phishing-Test, Hinweis unter der Google-Karte und Brotkrumen-Links lesbarer bzw. mit größerer Tippfläche · **Sprache** `lang="de-AT"` im Quelltext, auch wenn WordPress selbst auf Englisch eingestellt ist (Screenreader lesen deutsch vor, Suchmaschinen ordnen die Seite Österreich zu) · **Schneller sichtbar**: Der Einleitungstext im Seitenkopf zählt sofort als sichtbar (bessere LCP-Messung), die Einblend-Bewegung bleibt gleich |
| Neu in 2.9.1 | **Fußzeile neu geordnet**: vier ruhige Spalten – Marke mit Einzugsgebiet, **Leistungen** (inkl. „Alle Dienstleistungen“), **Selbst testen & Wissen** (Tools, Ratgeber, Lexikon) und **Kontakt** mit Öffnungszeiten und Live-Status. Neuer Menüplatz **„Fußzeile: Selbst testen & Wissen“** unter Design → Menüs; das bisherige Menü „ME-IT Leistungen“ wird beim Update einmalig automatisch aufgeteilt · **Porträts zeigen das Gesicht**: Autorenkasten, Artikelkopf, „Mein Tipp“ und Visitenkarte nutzen das Foto von Michael Esterbauer jetzt auf das Gesicht zugeschnitten statt des mittigen Ausschnitts (Hemd) – Ausschnitt anpassbar über `--face-scale`, `--face-x`, `--face-y` an `.meit-face` · **Wisch-Karten am Handy** („Für wen wir arbeiten“ auf der Startseite): Überschrift oben, Karten darunter zum Wischen mit Fortschrittsbalken und Pfeil-Knöpfen; vorher blieben die Karten am Handy unsichtbar, bis man sie seitlich ins Bild wischte · **Lesbarkeit im hellen Stil**: Titel und Links auf den dunklen Bildkarten sind wieder weiß statt dunkel auf dunkel |
| Neu in 2.9 | **Seitenkopf „Über uns“**: Visitenkarte mit dem **Foto von Michael Esterbauer** (dasselbe wie im Block „Ansprechpartner“), Region, Zielgruppen, Schwerpunkten und dem Satz „Zuhören, ehrlich sagen, sauber umsetzen.“ – der grüne Punkt am Foto leuchtet nur während der Öffnungszeiten · **Seitenkopf „Kontakt“**: Wochenplan Mo–So mit den Öffnungszeiten als Balken, **heute** hervorgehoben und eine Linie für **jetzt** (Wiener Zeit), darüber der Live-Status („Jetzt erreichbar · bis 16:30 Uhr“ bzw. „Geschlossen · wieder Mo ab 07:30 Uhr“, mit Feiertagen), dazu Telefon, E-Mail, Adresse und „Rückruf auf Wunsch“ · Alle Angaben kommen aus den **Firmendaten im Customizer** – ändern sich Öffnungszeiten oder Telefonnummer, passen sich die Karten von selbst an · Der Standard-Seitenkopf kann jetzt ebenfalls eine Grafik zeigen; das Feld heißt **„Grafik im Seitenkopf (rechts)“** und hat zusätzlich „Keine Grafik“ |
| Neu in 2.8.1 | **Eigene Grafik im Seitenkopf je Seite** – bisher zeigten alle sieben Security- und Tool-Seiten dasselbe Radar. Jetzt passt das Bild zum Inhalt: **EDR, MDR & SOC** behält Radar und Ereignisprotokoll · **IT-Notfall**: die ersten drei Schritte zum Abhaken mit Fortschritt, dazu Telefonnummer und „Datenschutz-Meldung: 72 h“ · **IT-Sicherheits-Check**: Beispiel-Ergebnis mit Punkte-Ring (64 von 100) und drei Prüfpunkten · **Phishing-Test**: die gefälschte Microsoft-Mail aus dem Test mit markierter Absender-Domain und gefährlichem Link · **Passwort-Check**: „Sommer2026!“ (sofort geknackt) gegen eine Passphrase (über eine Milliarde Jahre) – genau das, was der Check für diese Eingaben anzeigt · **NIS2-Check**: Einstufung in drei Schritten bis „Wichtige Einrichtung“ · **IT-Sicherheit selbst testen**: Werkzeugkasten mit allen Tools · alles im gleichen Karten-Look wie die Startseite, animiert, im hellen und dunklen Stil, am Handy unter dem Text · Die Grafik wählt sich **automatisch** nach der Seite; ändern im Feld „ME-IT: Seitenkopf & SEO“ → **„Grafik im Seitenkopf (rechts)“** |
| Neu in 2.8 | **Farbstil „Hell“** (Standard): Seitenköpfe hell mit zartem Türkis-Verlauf, Netzwerk-Animation und Status-Karten in Türkis auf Weiß · Sektionen, die bisher nachtblau waren, sind jetzt **helltürkis** · große Momente – Statement „Wir schon.“, Zoom-Statement, Laufschrift-Band, dritte Stapel-Karte, Kontaktkarte, empfohlenes Paket und der Abschluss **„Reden wir über Ihre IT.“** – in kräftigem **ME-IT-Türkis** mit dunkler Schrift und einer Markierung wie mit dem Leuchtstift · Mega-Menü, Handy-Menü, Schnellsuche (Strg+K), Ausfallkosten-Rechner, Einzugsgebiet-Karte, Ratgeber-Hilfekasten und 404-Seite ebenfalls hell · Türkis-Hervorhebungen in Überschriften kräftiger, damit sie auf Weiß gut lesbar sind (Kontrast nach WCAG geprüft) · Cursor-Begleiter als türkiser Ring · Der Editor zeigt die Seiten im gewählten Stil, die Stil-Namen passen sich an („Sektion (helltürkis)“, „Farbwechsel: wird beim Hineinscrollen türkis“) · **Umschalten** unter Design → Customizer → „ME-IT SEO & Effekte“ → **Farbstil**: „Hell (empfohlen)“ oder „Dunkel“ – Inhalte bleiben gleich, nur die Farben ändern sich |
| Neu in 2.7 | **NIS2-Check** (Block + Seite `/nis2-check/`): In drei kurzen Schritten – Branche, Mitarbeitende, Umsatz und Bilanzsumme – zeigt der Check, ob ein Betrieb nach dem **NISG 2026** als **wesentliche** oder **wichtige Einrichtung** gilt, nicht direkt betroffen ist oder als **Zulieferer** indirekt Nachweise liefern muss. Alle 18 Sektoren aus Anlage 1 und 2 sind drin, dazu die Sonderfälle Kommunikationsnetze, Vertrauensdienste, DNS/TLD und öffentliche Verwaltung. Die **Branchen-Suche** findet den Sektor auch über Alltagswörter („Ordination“, „Kläranlage“, „Bäckerei“, „Systemhaus“). Je nach Branche gibt es Hinweise zu DORA (Banken), Gesundheitswesen, Konzernzugehörigkeit und Bescheid-Einstufung. Im Ergebnis stehen eine **Zeitleiste mit Live-Countdown** bis zur Registrierung und zur Selbstdeklaration, ab wann Prüfungen möglich sind, die **zehn Mindestmaßnahmen** mit Links zu den passenden Leistungen, **Meldefristen 24 h / 72 h / 1 Monat**, Strafrahmen und die Verantwortung der Geschäftsführung. Bedienbar per Tastatur (Enter = weiter, im Ergebnis Escape = zurück), am Handy mit großen Auswahl-Kacheln. Ohne JavaScript erscheint eine vollständige Regel-Tabelle. Nichts wird gespeichert oder gesendet · **Seite „NIS2-Check“** mit Kurz-gesagt-Antwort, „Wer betroffen ist“, sechs Schritten, Maßnahmen-Tabelle, Fristen, Strafen, Lieferkette, acht FAQ und Quellen (RIS, WKO, EUR-Lex) · eingebunden im **Mega-Menü** (Firmenkunden › IT-Sicherheit, „Neu“), in der Fußzeile, in der **Tools-Übersicht** (jetzt sieben Werkzeuge), in der Schnellsuche, beim Lexikon-Begriff **NIS2** und in den FAQ von EDR/MDR/SOC und IT-Notfall · Vorlage **„NIS2-Check“** im Baukasten · **Cookie-Richtlinie** und Link **„Cookie-Einstellungen“** (Real Cookie Banner) in der Fußzeile – damit sind alle 25 Seiten der bisherigen Website eingebunden |
| Neu in 2.6 | **Phishing-Test** (Block + Seite `/phishing-test/`): neun nachgebaute Mails und SMS, wie sie in Österreich täglich ankommen – gefälschte Microsoft-Warnung, Chef-Masche, Paket-SMS, falsche FinanzOnline-Rückerstattung, geänderte Lieferanten-Bankdaten, ZIP-„Mahnung“ und dazwischen echte Nachrichten. Pro Nachricht „Echt“ oder „Phishing“ wählen, danach werden die Warnzeichen **direkt in der Mail markiert** und erklärt; Links zeigen beim Darüberfahren (am Handy: Antippen) ihr wahres Ziel. Am Ende Ergebnis-Ring, fünf Regeln, Buttons zu Schulung und IT-Notfall. Ohne JavaScript: alle Nachrichten mit aufklappbarer Auflösung · **Passwort-Check** (Block + Seite `/passwort-check/`): schätzt die Zeit zum Knacken so, wie Angreifer wirklich vorgehen – erkennt häufige Passwörter, Namen, deutsche Wörter, Jahreszahlen, Tastaturfolgen wie „qwertz“, Muster wie „Sommer2026!“ – mit Stärke-Balken und konkreten Tipps; nichts verlässt den Browser · **Passphrasen-Generator**: 5–8 zufällige deutsche Wörter (sicherer Zufall des Browsers), Trennzeichen und Zahl wählbar, Kopieren-Knopf, „Im Check testen“ · **Übersicht „IT-Sicherheit selbst testen“** (`/it-sicherheit-testen/`) mit allen Tools und eingebautem Ausfallkosten-Rechner, im Mega-Menü „Firmenkunden“, Spalte IT-Sicherheit („Neu“), und in der Fußzeile; Brotkrumen Startseite › IT-Sicherheit selbst testen › Tool · Ratgeber „Phishing erkennen“ verlinkt auf den Test · **Datum immer auf Deutsch** („4. Dezember 2026“, mit „Jänner“) – unabhängig von der WordPress-Sprache |
| Neu in 2.5 | **IT-Lexikon** (`/it-lexikon/`): 38 Fachbegriffe von 3-2-1-Regel bis Zero-Day in einfachem Deutsch, mit A–Z-Leiste, Sofort-Filter (findet auch „2FA“, „MFA“ oder „Schadsoftware“), Sprungmarken und Link zur passenden Leistung oder zum Ratgeber-Artikel; für Google und KI-Suche als *DefinedTermSet* ausgezeichnet · **Begriffe im Text erklärt**: Kommt ein Fachbegriff in einem Text vor, ist das erste Vorkommen dezent unterstrichen – ein Klick öffnet ein kleines Erklär-Kästchen mit Link ins Lexikon (Tastatur und Screenreader inklusive, abschaltbar im Customizer) · Begriffe **pflegen wie Seiten**: eigener Menüpunkt „IT-Lexikon“ im Admin (Titel, „Kurz erklärt“, Text, andere Schreibweisen, passende Seite) · Begriffe auch in der **Schnellsuche** (Strg+K) · **Ausfallkosten-Rechner** (Block + Vorlage): Mitarbeitende, Dauer, Stundensatz, wie stark die Arbeit stillsteht und optional entgangener Umsatz – das Ergebnis zählt live hoch, am Handy bleibt der Betrag unten sichtbar; ohne JavaScript steht eine Beispielrechnung da. Eingebaut auf der Startseite und auf der Seite IT-Risikoanalyse |
| Neu in 2.4 | **Bearbeiten direkt auf der Website**: Wer eingeloggt ist, fährt mit der Maus über einen Abschnitt und klickt „Abschnitt bearbeiten“ – der Editor öffnet sich genau an diesem Block. „Seitenkopf bearbeiten“ springt zu Überschrift, Dachzeile und Buttons. Besucher sehen davon nichts; ein- und ausblenden über die Admin-Leiste („Im Baukasten bearbeiten“ → „Bearbeiten-Knöpfe ausblenden“) · **Seitenvorlagen** in der Baukasten-Zentrale: **Leistungsseite**, **Branchenseite** und **Aktions-/Angebotsseite** mit fertigem Aufbau für Google und KI-Suche (Kurz gesagt, Vorteile, Ablauf, Tipp, häufige Fragen, Einzugsgebiet bzw. Formular). Die Seite entsteht als Entwurf, alle Stellen zum Ausfüllen sind als „[Hier: …]“ markiert · **Platzhalter-Wächter** im Editor: Hinweis mit Anzahl und „Zum nächsten Platzhalter“, zusätzlich im Schritt „Veröffentlichen“ · Feinschliff: Rechtstexte mit bündiger Überschrift, Inhalt hebt sich unten wie eine Karte von der Fußzeile ab, lange Button-Texte brechen am kleinen Handy um |
| Neu in 2.3 | **Original-Logo** (ME-IT mit Ring, „sicher \| innovativ \| persönlich“) unverändert in Kopf, Fußzeile, Intro, Google-Daten (Schema) und Vorschaubild für Facebook/LinkedIn/WhatsApp – scharf auf Retina-Bildschirmen, nur 8 KB · **Helle, schwebende Kopfleiste** mit abgerundeten Ecken, die beim Scrollen leicht Schatten bekommt · **Helle Fußzeile** mit Logo · **Intro** zeigt das Original-Logo mit kreisförmiger Enthüllung · Farben exakt aus dem Logo (Türkis `#00bcd4`/`#00ced4`, Grau `#5a5656`) · **Menüpunkt „ME-IT Baukasten“** im Admin: Schnellzugriff (Startseite bearbeiten, neue Seite, Ratgeber-Artikel, Logo/Farben/Firmendaten, Effekte, Menü, Inhalte einrichten), alle Seiten mit „Bearbeiten“/„Ansehen“, Anleitung in sechs Schritten, Übersicht aller Vorlagen, Blöcke und Animationen · In der Admin-Leiste heißt „Seite bearbeiten“ jetzt **„Im Baukasten bearbeiten“** · Der Editor zeigt Stapel-Karten, Laufschrift und Statements jetzt so, wie sie auf der Website aussehen |
| Neu in 1.2 | **Schwebender Kontakt-Button** (Anrufen, WhatsApp, E-Mail, Anfrage) – ersetzt das Plugin Chaty, lädt nichts von Dritten · **Google-Karte mit 2-Klick-Lösung** (Block „Google-Karte“, lädt erst nach Klick, Entscheidung optional gemerkt) · **Tabs** (Block „Tabs“ mit beliebigem Inhalt pro Reiter, ohne JavaScript alle Inhalte untereinander) · **Kundenstimmen** (Zitat-Block im Stil „Kundenstimme“ + Vorlage) · **Wellen, Schrägen und Bögen** als Übergang zwischen Sektionen (Seitenleiste → „Übergang zur Nachbar-Sektion“, Farbe passt sich automatisch an) |
| Neu in 2.2 | **IT-Notfall-Seite** (`/it-notfall/`): Sofortmaßnahmen für Hackerangriff/Verschlüsselung, Phishing-Klick, Datenverlust und Geräteausfall als **Abhaklisten** (Punkte anklicken, Fortschrittsbalken, Stand bleibt im Tab erhalten, mit Tastatur und Screenreader bedienbar) – mit Hinweisen zur Meldepflicht (Datenschutzbehörde binnen 72 Stunden) und Notruf 133 · **Schnellsuche** mit **Strg+K**, „/“ oder der Lupe im Kopf: findet Seiten, häufige Fragen und Ratgeber-Artikel sofort im Browser, auch bei Tippfehlern und ohne Umlaute; Aktionen „Anrufen“, „KI-Assistent“, „Rückruf“ direkt aus der Suche · **IT-Ratgeber** (Blog) mit modernem Artikel-Layout: Lesezeit, mitlaufendes Inhaltsverzeichnis, Lesefortschritt, Autorbox (Michael), passende Artikel, Themen-Filter; drei Fachartikel zu **Phishing**, **3-2-1-Backup** und **Microsoft 365 absichern** (strukturierte Daten *BlogPosting* + *FAQPage*); Block „Ratgeber-Artikel“ für jede Seite, auf der Startseite schon eingebaut · **Ablauf-Linie**: Bei den nummerierten Schritten („So starten wir“) füllt sich beim Scrollen eine Linie von Schritt zu Schritt (am Handy senkrecht) · **Schalter „Animationen“** in der Fußzeile: Besucher können alle Effekte ausschalten, die Wahl wird im Browser gemerkt |
| Neu in 2.1 | **Intro** beim ersten Besuch: Das ME-IT-Logo zeichnet sich, dann hebt sich ein Vorhang (ca. 1,5 s, einmal pro Sitzung, reines CSS, blockiert keine Klicks und verzögert die Ladezeit-Messung nicht) · **Live-Status „Jetzt erreichbar“** mit Wiener Zeit und allen österreichischen Feiertagen (auch Ostermontag, Pfingstmontag, Fronleichnam): im Kontakt-Button, im Abschluss, in der Kontaktkarte und als grüner Punkt am Telefon-Knopf; Betriebsurlaub im Customizer eintragbar · **Einzugsgebiet-Karte** (Block): gezeichnete Karte mit den Orten nach echten Koordinaten, Salzach, Entfernungsringen, Radar-Puls ab Hallein und Linien, die sich beim Hineinscrollen zeichnen; daneben die Luftlinie zu jedem Ort – ohne Google, ohne Cookies · **Dachzeilen-Decoder**: kleine Überschriften „entschlüsseln“ sich wie ein Terminal · **Hintergrundvideo** für die Startseite (optional, Customizer): automatisch in Markenfarbe eingefärbt, nur am Computer/Tablet, nicht bei Datensparen · **Neue 404-Seite** mit Glitch-„404“, Netzwerk-Animation, Suche und wichtigsten Links |
| Neu in 2.0 (Motion) | **Seitenkopf**: Wörter der Überschrift steigen nacheinander auf, dahinter ein **Netzwerk, das auf die Maus reagiert** · **Weiches Scrollen** (Lenis, nur am Computer) · **Cursor-Begleiter** mit Hinweisen wie „Ansehen“ · **magnetische Buttons** · Überschriften erscheinen **Wort für Wort aus einer Maske**, Bilder werden **enthüllt** · **Riesen-Laufschrift**, die mit dem Scroll-Tempo mitläuft · **Statement**: Sektion wird beim Hineinscrollen dunkel, bleibt stehen, der Text füllt sich Wort für Wort · **Leistungsliste groß** mit Bildvorschau, die der Maus folgt · **Horizontal-Reihe** („Für wen wir arbeiten“): am Computer seitwärts beim Scrollen, am Handy zum Wischen · **Stapel-Karten** · **riesige Kennzahlen** · großer Abschluss **„Reden wir über Ihre IT.“** mit rotierendem Anruf-Button · **Fußzeile als Vorhang** · **Seitenwechsel als Kreis vom Klickpunkt** (seit 2.21) · alles auch im Editor als Block-Stile, Vorlagen und Animations-Optionen |
| Neu in 1.3 | **KI-Assistent** im Kontakt-Button: beantwortet Fragen rund um die Uhr auf Basis Ihrer Seiteninhalte (Claude von Anthropic, eigener API-Schlüssel nötig, standardmäßig aus) – mit KI-Hinweis und Einwilligung vor dem ersten Satz, Notfall-Sofortmaßnahmen bei Hackerverdacht, Limits und Kostenzähler · **Rückruf-Service** (Formular im Kontakt-Button, kommt per E-Mail, auf Wunsch mit Chat-Verlauf) · **IT-Sicherheits-Check** als Block und eigene Seite: 10 Fragen, Punkte von 0–100, die drei wichtigsten nächsten Schritte, alles nur im Browser · **Fernwartung**-Link im Kontakt-Button (Customizer) · jeder Button mit Link `#ki-assistent` oder `#rueckruf` öffnet Chat bzw. Rückruf |
| Design | Helle, schwebende Kopfleiste mit Original-Logo, dunkle Seitenköpfe in ME-IT-Türkis, Beitragsbild mit langsamem Zoom, Karten, Mega-Menü, Kontaktband, helle Fußzeile mit Logo und Firmendaten |
| Zoom-Effekte | Hintergrund zoomt beim Scrollen heran; Ken-Burns-Zoom auf Seitenkopf-Bildern; Inhalte blenden gestaffelt mit Zoom ein; großes **Zoom-Statement** (Text zoomt, Kreis öffnet sich); 3D-Neigung; Lichtkegel auf Karten; Zahlen zählen hoch |
| Rücksicht | Alle Effekte aus bei „Bewegung reduzieren“, per Schalter im Customizer oder – ab 2.2 – vom Besucher selbst per Schalter „Animationen“ in der Fußzeile; ohne JavaScript ist alles sofort sichtbar |
| Texte (SEO + KI-Suche) | Jede Leistungsseite beginnt mit einer **„Kurz gesagt“-Antwort** (wer, was, wo – genau das zitieren Google und KI-Assistenten). Dazu persönliche **„Tipps von Michael“**, Einzugsgebiet mit Orten, ehrliche FAQ. Keine erfundenen Zahlen, Kunden oder Zertifikate. |
| Bilder | 34 Bilder von der bisherigen Website ausgewählt, als **WebP** optimiert (19 MB → 2,1 MB), mit sprechenden Dateinamen und **beschreibenden Alt-Texten**. KI-generierte Bilder sind im Alt-Text als „(Symbolbild)“ gekennzeichnet. Echte Porträtfotos von Michael und die Referenz-Logos (Stangl, Cleanos) sind prominent eingebunden. |
| SEO | Eine H1 je Seite, Brotkrumen, strukturierte Daten: **LocalBusiness**, **Person** (Michael), **Service**, **FAQPage**, **WebPage** mit Aktualisierungsdatum, **BreadcrumbList**. Autorbox „zuletzt aktualisiert“ unter Leistungsseiten. Sprache **de-AT**. Keine doppelten Tags, wenn All in One SEO aktiv ist. |
| KI-Suche (GEO) | **`/llms.txt`** – automatisches Kurzprofil für ChatGPT, Perplexity, Gemini & Co.; klare Fakten (Sitz, Gründung, Einzugsgebiet, Leistungen) überall gleich; Quellenangaben auf der Security-Seite |
| Google | Customizer-Felder für **Google-Unternehmensprofil** und **„Bewertung schreiben“-Link** → Buttons im Kontaktbereich, Link in der Fußzeile, `sameAs` in den strukturierten Daten |
| Rechtliches | Impressum-Entwurf nach § 5 ECG, § 63 GewO und § 25 MedienG; Pflichtangaben kommen aus den Firmendaten. **Kein OS-Plattform-Link mehr** (Plattform seit 20.07.2025 eingestellt). Baustein „Technik dieser Website“ für die Datenschutzerklärung. |
| Tempo | Selbst gehostete Schriften (DSGVO), 2 blockierende CSS-Dateien, die Effekt- und Chat-Stile laden nicht blockierend nach. Effekte werden erst kurz vor dem Hineinscrollen vorbereitet, das Netzwerk im Seitenkopf startet erst nach dem Laden und pausiert außerhalb des Bildes. Weiches Scrollen wird nur am Computer nachgeladen. Kein jQuery; neue JPEG-Uploads erhalten WebP-Unterformate |
| Rücksicht 2.0 | Bei „Bewegung reduzieren“ sind alle Effekte aus (keine Laufschrift-Bewegung, kein Pinnen, kein weiches Scrollen); ohne JavaScript ist alles lesbar. Am Handy: Wischen statt Pinnen, kein Cursor, kein weiches Scrollen |
| Sicherheit | XML-RPC aus, keine Versionsnummer im Quelltext, keine Benutzernamen über `?author=` oder Sitemap |

**Messwerte lokal** (Lighthouse Mobil, Testserver mit gzip wie auf einem normalen Hosting, Stand 2.9.2, heller und dunkler Stil gleich schnell): Performance 92–98 (Tool-Seiten inkl. NIS2-Check: 96–97),
Barrierefreiheit 100, Best Practices 100, SEO 100, CLS 0. Im echten Browser erscheint der Einleitungstext im Seitenkopf mit dem ersten Bild
(LCP = FCP, Startseite am Handy mit gedrosselter CPU: 1,25 s). Alle ~2.700 Blöcke auf 35 Seiten und 3 Artikeln öffnen im Editor ohne Fehler; kein horizontales Scrollen von 360 bis 1920 px.

## Installation (zuerst auf Staging!)

1. **Sicherung** (Dateien + Datenbank), am besten zuerst auf einer Staging-Kopie testen.
2. **Design → Themes → Theme hochladen** → `meit.zip` → Installieren → **Aktivieren**.
3. **Design → Customizer → ME-IT Firmendaten** prüfen und ergänzen. Besonders wichtig:
   - **Gewerbe laut Gewerbeschein**. Das Feld ist absichtlich leer, bis es ausgefüllt ist; das Impressum zeigt so lange „bitte ergänzen“.
   - Gewerbebehörde (Vorschlag: Bezirkshauptmannschaft Hallein), Kammer, Unternehmensgegenstand
   - **Google-Unternehmensprofil** und **Bewertungslink** (Unternehmensprofil → „Rezensionen erhalten“), LinkedIn
4. **Design → ME-IT Inhalte**:
   - Seiten anhaken.
   - **„Vorhandene Seiten überschreiben“** anhaken (der alte Stand bleibt als Revision erhalten).
   - Bilder übernehmen, Menüs anlegen.
   - Optional **„Impressum durch den neuen Entwurf ersetzen“** anhaken.
   - Auf **Inhalte einrichten** klicken.
5. **All in One SEO**: Titel und Beschreibungen der bestehenden Seiten bleiben erhalten. Für `/edr-mdr-soc/` eintragen (Vorschläge
   stehen im Feld „ME-IT: Seitenkopf & SEO“). Den Abschnitt „Technik dieser Website“ (Vorlage) in die Datenschutzerklärung übernehmen.
6. **Colibri Page Builder Pro**, **Colibri WP** und **Chaty** deaktivieren (der Kontakt-Button ist jetzt im Theme;
   WhatsApp-Nummer im Customizer unter „ME-IT Firmendaten“ eintragen, Schalter unter „ME-IT SEO & Effekte“).

Per WP-CLI: `wp meit import --overwrite [--impressum] [--pages=edr-mdr-soc,contact] [--skip-menus] [--skip-media] [--posts|--skip-posts] [--publish-posts] [--overwrite-posts]`

**Update auf 2.8:** Theme-ZIP hochladen („Aktuelle Version ersetzen“) – fertig. Die Website erscheint sofort im **hellen Farbstil**;
Inhalte müssen nicht neu eingespielt werden. Wer den dunklen Look behalten will: Design → Customizer → „ME-IT SEO & Effekte“ →
**Farbstil** → „Dunkel“. Für Entwickler: Filter `meit_light_style` (true/false) überstimmt die Einstellung, die Farben des hellen
Stils stehen gesammelt in `assets/css/light.css` (Variablen `--tq`, `--tq-deep`, `--tint` …). Die Hauptfarbe aus dem
Customizer (Markenfarben) gilt auch im hellen Stil; die dunkleren Türkis-Töne für gut lesbare Schrift stehen in `light.css`.

**Update auf 2.22:** ZIP hochladen („Aktuelle Version ersetzen“). Für die neuen Szenen und Selbsttest-Reihen zwei Wege: (a) **Design → ME-IT Inhalte**: die 14 Leistungsseiten, **Leistungen**, **Privatkunden**, **IT für Ordinationen** und **IT-Sicherheit selbst testen** anhaken, „Vorhandene Seiten … überschreiben“ wählen und starten (Menüs- und Bilder-Haken entfernen) – nur bei Seiten, an denen nichts selbst geändert wurde; oder (b) die Seite bearbeiten, nach der Einleitung einen Abschnitt einfügen und darin den Block **„Szene (animierte Grafik in Schritten)“** mit der passenden Szene; vor den Fragen einen Abschnitt mit dem Block **„Werkzeug-Vitrine (alle Selbsttests)“**, dort „Nur diese Werkzeuge“ ausfüllen (Kürzel stehen in der Hilfe darunter) und Anordnung **„Reihe“** wählen. Für Entwickler: Szenen kommen aus `meit_szenen()` (Filter `meit_szenen`: Name, Dachzeile, Titel, vier Schritte, Zeichen-Funktion), Werkzeuge aus `meit_tools_list()` (Filter `meit_tools_list`). Die Szenen-Grafik steuert sich über `data-step` am Block: Klassen `s2`–`s5` erscheinen ab Schritt N, `o1`–`o5` nur in Schritt N, `u2`–`u5` verschwinden ab Schritt N, `m2`–`m4` bewegen sich (`--tx`, `--ty`, `--ts`), `h1`–`h5` heben Kacheln hervor (siehe `assets/css/szene.css`).

**Update auf 2.21:** ZIP hochladen („Aktuelle Version ersetzen“). Kreis-Seitenwechsel und schnellerer Start wirken sofort. Für die **Werkzeug-Vitrine** auf der Startseite zwei Wege: (a) **Design → ME-IT Inhalte**: die **Startseite** anhaken, „Vorhandene Seiten … überschreiben“ wählen und starten (Menüs- und Bilder-Haken entfernen) – nur, wenn dort nichts selbst geändert wurde; oder (b) die Startseite bearbeiten, vor „So starten wir“ einen Abschnitt mit Stil „Sektion (hellgrau)“ einfügen und darin den Block **„Werkzeug-Vitrine (alle Selbsttests)“** (Kategorie „ME-IT Baukasten“). Für Entwickler: Die Kacheln kommen aus `meit_tools_list()` und lassen sich über den Filter `meit_tools_list` ändern; Skripte, die erst nach dem Laden starten sollen, markiert `meit_script_late( 'handle' )`.

**Update auf 2.20:** ZIP hochladen („Aktuelle Version ersetzen“). Flug durch den Ring, rollende Knopf-Texte und Karten-Neigung wirken sofort. Für die **Scroll-Story** auf der Seite EDR, MDR & SOC zwei Wege: (a) **Design → ME-IT Inhalte**: die Seite **„EDR, MDR & SOC“** anhaken, „Vorhandene Seiten … überschreiben“ wählen und starten (Menüs- und Bilder-Haken entfernen) – nur, wenn dort nichts selbst geändert wurde; oder (b) die Seite bearbeiten, den Abschnitt „Ablauf bei einem Angriff“ durch den Block **„Scroll-Story (Grafik bleibt stehen)“** ersetzen (Kategorie „ME-IT Baukasten“) und als Hinweis darunter den Satz zu den vorab festgelegten Sofortmaßnahmen eintragen. Der Block ist für einen dunklen Abschnitt gestaltet (Abschnitt-Stil „Dunkel“). Für Entwickler: Die Grafik-Zustände hängen am Attribut `data-step` (1–5) der Bühne und stehen in `assets/css/story.css`.

**Update auf 2.19:** ZIP hochladen („Aktuelle Version ersetzen“). Die Tests bieten „Im Profil merken“ an, sobald auf der Seite „IT-Sicherheit selbst testen“ der Block **„Sicherheitsprofil (alle Tests)“** steht – vorher bleibt alles wie bisher. Zwei Wege: (a) **Design → ME-IT Inhalte**: die Seite **„IT-Sicherheit selbst testen“** anhaken, „Vorhandene Seiten … überschreiben“ wählen und starten (Menüs- und Bilder-Haken entfernen) – nur, wenn dort nichts selbst geändert wurde; oder (b) die Seite bearbeiten und unter den Tool-Karten den Block „Sicherheitsprofil (alle Tests)“ einfügen (Kategorie „ME-IT Baukasten“). **Datenschutzerklärung ergänzen**: Vorlage „Datenschutz: Abschnitt ‚Technik dieser Website‘“ einfügen und den neuen Punkt **„Sicherheitsprofil der Selbsttests“** (und den geänderten Satz beim IT-Sicherheits-Check) übernehmen – der Text nennt als Grundlage § 165 Abs. 3 TKG 2021 (Speichern nur, weil der Besucher es ausdrücklich anfordert); bitte wie die übrige Datenschutzerklärung rechtlich gegenlesen lassen. Die geänderten FAQ-Antworten zum Speichern (IT-Sicherheits-Check, Backup-Check, Support-Ende-Check, Tools-Übersicht) stehen nur in neu importierten Seiten. Für Entwickler: Filter `meit_profil_tools` (welche Tests, Reihenfolge, Texte), `meit_profil_page` (Slug der Profil-Seite) und `meit_profil_url` (Ziel-Adresse); eigene Tests melden ihr Ergebnis mit `(window.meitProfilQ = window.meitProfilQ || []).push([box, key, {level, title, label, todo}])`.

**Update auf 2.18:** ZIP hochladen („Aktuelle Version ersetzen“). Alles wirkt sofort, außer dem neuen Seitentitel des IT-Lexikons: der steht nur in neu importierten Inhalten. Bestehende Seite: IT-Lexikon bearbeiten → Feld „SEO-Titel“ im Kasten „ME-IT: Seitenkopf & SEO“ unter dem Inhalt → `IT-Lexikon: Sicherheit, Backup & Netzwerk erklärt | ME-IT`. Für Entwickler: neue Filter `meit_llms_groups` (Abschnitte und Seiten in `llms.txt`) und `meit_breadcrumb_tools` (welche Seiten als Tool unter „IT-Sicherheit selbst testen“ einsortiert werden und die `WebApplication`-Daten bekommen).

**Update auf 2.17.1:** ZIP hochladen („Aktuelle Version ersetzen“). Ist Turnstile eingerichtet, ist der Chat damit sofort geschützt – keine weiteren Schritte im Cloudflare-Dashboard (dasselbe Widget, Aktion „chat“). **Datenschutzerklärung**: im Absatz „Spam-Schutz (Cloudflare Turnstile)“ den KI-Assistenten ergänzen – am einfachsten die Vorlage „Datenschutz: Abschnitt ‚Technik dieser Website‘“ einfügen und den neuen Absatz übernehmen (bestehende Seiten ändern sich nicht von selbst). Im Cookie-Banner beim Dienst Cloudflare Turnstile als Zweck „Schutz der Formulare und des Chats vor Spam“ eintragen.

**Update auf 2.17:** ZIP hochladen („Aktuelle Version ersetzen“). Dann **Design → ME-IT Inhalte**: die Seite **„Backup-Check“** anhaken und starten (Menüs- und Bilder-Haken entfernen). Wer an den Seiten **„IT-Sicherheit selbst testen“**, **„Cloud Backup & Disaster Recovery“** und **„Support-Ende-Check“** nichts selbst geändert hat, kann sie mit „Vorhandene Seiten … überschreiben“ neu einspielen – dann erscheinen dort die neue Karte, die neue FAQ und der Verweis auf den Backup-Check. Der Ratgeber-Artikel „Backup nach der 3-2-1-Regel“ bekommt den Link per WP-CLI mit `--posts --overwrite-posts` (oder von Hand: ein Satz mit Link auf `/backup-check/` vor „So testen Sie die Wiederherstellung“). Menü: unter **Design → Menüs** die Seite im Hauptmenü in die Spalte **IT-Sicherheit** unter „Cloud Backup“ ziehen, Titel „Backup-Check“, CSS-Klassen `icon-backup badge-neu`, außerdem ins Fußmenü „ME-IT Selbst testen & Wissen“ – oder im Importer die Menüs neu anlegen lassen. Der Lexikon-Begriff **Air Gap** kommt mit „Lexikon-Begriffe anlegen“ dazu. Ein Absatz in der Datenschutzerklärung ist nicht nötig: Der Check rechnet im Browser und überträgt nichts. Für Entwickler: `meit_backup_speeds` (MB/s für Netzwerk, USB, Band) und `meit_backup_data` (Speicherorte, Fragen, Stufen der Regler).

**Update auf 2.16:** ZIP hochladen („Aktuelle Version ersetzen“). Dann **Design → ME-IT Inhalte**: die Seite **„Aktuelle Sicherheitswarnungen“** anhaken und starten (Menüs- und Bilder-Haken entfernen). Wer an der Seite **„EDR, MDR & SOC“** nichts selbst geändert hat, kann sie mit „Vorhandene Seiten … überschreiben“ neu einspielen – dann erscheint dort der kompakte Block mit den drei neuesten Warnungen (sonst im Editor den Block „Aktuelle Sicherheitswarnungen“ einfügen und „Kompakt“ wählen). Menü: unter **Design → Menüs** die Seite im Hauptmenü in die Spalte **IT-Sicherheit** ziehen, Titel „Aktuelle Warnungen“, CSS-Klassen `icon-shield-alert badge-neu`, außerdem ins Fußmenü „ME-IT Selbst testen & Wissen“ – oder im Importer die Menüs neu anlegen lassen. Die Lexikon-Begriffe CVE und CVSS kommen mit „Lexikon-Begriffe anlegen“ dazu. **Technik:** Der Server muss `https://www.cert.at` erreichen dürfen (bei fast allen Hostern Standard); die Meldungen werden in der Option `meit_cw_cache` zwischengespeichert und über WP-Cron aufgefrischt. Wer einen Seiten-Cache (z. B. WP Rocket, LiteSpeed Cache) nutzt, sollte die Seite „Aktuelle Sicherheitswarnungen“ höchstens eine Stunde cachen lassen. Ein Absatz in der Datenschutzerklärung ist nicht nötig: Besucher verbinden sich erst beim Anklicken einer Meldung mit cert.at. Für Entwickler: `meit_cw_feeds`, `meit_cw_ttl`, `meit_cw_topics`, `meit_cw_new_days`, `meit_cw_stats_days`.

**Update auf 2.15:** ZIP hochladen („Aktuelle Version ersetzen“). Dann **Design → ME-IT Inhalte**: nur die Seite **„Support-Ende-Check“** anhaken und starten (Menüs- und Bilder-Haken entfernen). Wer an den Seiten nichts selbst geändert hat, kann zusätzlich **„IT-Sicherheit selbst testen“** (neue Kachel), **„Windows Server & Microsoft 365“** (neue FAQ mit Verweis auf den Check) und **„Website-Check“** (Verweis unten) mit „Vorhandene Seiten … überschreiben“ neu einspielen. Menü: unter **Design → Menüs** die Seite „Support-Ende-Check“ im Hauptmenü in die Spalte **IT-Infrastruktur** ziehen und unter „CSS-Klassen“ `icon-calendar-check badge-neu` eintragen (Klassen-Feld über „Ansicht anpassen“ einblenden), außerdem ins Fußmenü „ME-IT Selbst testen & Wissen“ – oder im Importer die Menüs neu anlegen lassen (setzt eigene Menü-Änderungen zurück). Die Lexikon-Begriffe Support-Ende und ESU kommen mit „Lexikon-Begriffe anlegen“ dazu. Ein Absatz in der Datenschutzerklärung ist nicht nötig: Der Check läuft nur im Browser und schickt nichts an den Server. Eigene Produkte oder geänderte Termine lassen sich über den Filter `meit_lifecycle_products` ergänzen.

**Update auf 2.14:** ZIP hochladen („Aktuelle Version ersetzen“). Dann **Design → ME-IT Inhalte**: nur die Seite **„Website-Check“** anhaken und starten (Menüs- und Bilder-Haken entfernen). Wer an den Seiten nichts selbst geändert hat, kann zusätzlich **„IT-Sicherheit selbst testen“** (neue Kachel), **„E-Mail-Check“** (Verweis auf den Website-Check) und **„Datenschutz“** (neuer Absatz zum Website-Check) mit „Vorhandene Seiten … überschreiben“ neu einspielen – sonst den Absatz aus `content/legal.php` von Hand übernehmen. Fußmenü: unter **Design → Menüs** die Seite „Website-Sicherheits-Check“ in das Menü „ME-IT Selbst testen & Wissen“ ziehen, Titel „Website-Check“ (oder im Importer die Menüs neu anlegen lassen – das setzt eigene Menü-Änderungen zurück). Die Lexikon-Begriffe HTTPS und HSTS kommen mit „Lexikon-Begriffe anlegen“ dazu. Der Server braucht PHP mit OpenSSL und darf ausgehende Verbindungen auf Port 80 und 443 öffnen (`stream_socket_client`, bei fast allen Hostern Standard); fehlt das, zeigt der Check einen freundlichen Hinweis statt eines Fehlers.

**Update auf 2.13:** ZIP hochladen („Aktuelle Version ersetzen“). Dann **Design → ME-IT Inhalte**: nur die Seite **„E-Mail-Check“** anhaken und starten (Menüs- und Bilder-Haken entfernen). Wer an den Seiten nichts selbst geändert hat, kann zusätzlich **„IT-Sicherheit selbst testen“** (neue Kachel) und **„Datenschutz“** (neuer Absatz zum E-Mail-Check) mit „Vorhandene Seiten … überschreiben“ neu einspielen – sonst den Absatz aus `content/legal.php` von Hand übernehmen. Menüpunkt: unter **Design → Menüs** die Seite „E-Mail-Sicherheits-Check“ in die Spalte „IT-Sicherheit“ ziehen, Titel „E-Mail-Check“, CSS-Klassen `icon-mail-check badge-neu` (oder im Importer die Menüs neu anlegen lassen – das setzt eigene Menü-Änderungen zurück). Die Lexikon-Begriffe SPF, DKIM und DMARC kommen mit „Lexikon-Begriffe anlegen“ dazu. Der Server muss DNS-Abfragen aus PHP erlauben (`dns_get_record`, bei fast allen Hostern Standard); fehlt die Funktion, zeigt der Check einen freundlichen Hinweis statt eines Fehlers.

**Update auf 2.12:** ZIP hochladen („Aktuelle Version ersetzen“) – für Besucher ändert sich nichts. Nur falls die Vorversion 2.12.0 mit den Switch-Fotos schon eingespielt war: bei „Netzwerk & WLAN“ das Beitragsbild wieder auf „WLAN-Access-Point an der Decke …“ stellen und unter „Grafik im Seitenkopf“ wieder „Automatisch“ wählen, auf der Startseite bei der Karte „Hardware“ das Bild zurücktauschen und die zwei Fotos in der Mediathek löschen.

**Update auf 2.11:** ZIP hochladen („Aktuelle Version ersetzen“) – solange keine Turnstile-Schlüssel eingetragen sind, ändert sich für Besucher nichts. Spam-Schutz einschalten: siehe **„Cloudflare Turnstile einrichten“**. Danach den Datenschutz-Absatz übernehmen (Schritt 6) und eine Testanfrage schicken.

**Update auf 2.10:** ZIP hochladen („Aktuelle Version ersetzen“). Die Kontaktseite zeigt danach sofort den Anfrage-Assistenten, Seiten müssen nicht neu eingespielt werden. Zwei Dinge bitte erledigen:
- **Testanfrage schicken** und prüfen, ob die Mail ankommt (Empfänger ist die E-Mail-Adresse unter Customizer → Firmendaten). Kommt nichts an, verschickt das Hosting keine Mails: ein SMTP-Plugin (z. B. WP Mail SMTP) mit dem Firmen-Postfach einrichten.
- **Datenschutzerklärung ergänzen**: Bestehende Seiten ändern sich beim Update nicht. Im Editor der Datenschutzerklärung die Vorlage **„Datenschutz: Abschnitt ‚Technik dieser Website‘“** einfügen (Kategorie ME-IT) und den Absatz „Kontaktformular (Anfrage-Assistent)“ übernehmen bzw. den alten Absatz zum Kontaktformular damit ersetzen.
- Contact Form 7 wird nicht mehr gebraucht und kann deaktiviert werden – außer es ist unter „Kontaktformular“ bewusst weiter ausgewählt.

**Update auf 2.9.2:** ZIP hochladen („Aktuelle Version ersetzen“) – sonst nichts. Seiten müssen nicht neu eingespielt werden; Druckansicht, Lexikon-Korrektur und Farbanpassung wirken sofort.

**Update auf 2.9.1:** ZIP hochladen („Aktuelle Version ersetzen“) – sonst nichts. Die Fußzeile teilt das Menü „ME-IT Leistungen“ beim ersten Seitenaufruf selbst auf (Tools, Ratgeber und Lexikon wandern in das neue Menü „ME-IT Selbst testen & Wissen“). Wer das Fußzeilen-Menü schon selbst umbenannt oder den neuen Menüplatz belegt hat, behält seine Menüs unverändert.

**Update auf 2.8.1 / 2.9:** ZIP hochladen – die neuen Seitenkopf-Grafiken erscheinen sofort, ohne neues Einspielen (Zuordnung über die
Seiten-Adresse: `about`/`ueber-uns`, `contact`/`kontakt` und die Security-Seiten). Eigene Seiten mit Seitenkopf „Security“ zeigen weiterhin
das Radar oder die im Feld gewählte Grafik; eigene Seiten mit Standard-Kopf zeigen wie bisher das Symbol, außer im Feld ist eine Grafik
gewählt. Für Entwickler: Filter `meit_hero_visual` (Parameter: Grafik, Seite, `'security'` oder `'default'`; Rückgabe z. B. `'nis2'`
oder `'none'`), Vorlagen in `template-parts/hero-visual-*.php`.

**Update auf 2.7:** Theme-ZIP hochladen („Aktuelle Version ersetzen“), dann unter **Design → ME-IT Inhalte**:
- bei den Seiten **NIS2-Check** anhaken, dazu **„Hauptmenü … anlegen“** (bringt den Menüpunkt „NIS2-Check“ in Firmenkunden › IT-Sicherheit);
  die übrigen Häkchen entfernen → Inhalte einrichten. Wer das Menü selbst angepasst hat, lässt das Menü-Häkchen weg und
  fügt die Seite unter Design → Menüs ein (Klassen `icon-file-check badge-neu`).
- Wer **IT-Sicherheit selbst testen**, **EDR, MDR & SOC** und **IT-Notfall** nicht selbst geändert hat, spielt sie mit
  „überschreiben“ neu ein: Die Tools-Übersicht bekommt die NIS2-Karte, die beiden anderen Seiten einen Link in den FAQ.
  Sonst die NIS2-Karte im Editor von Hand ergänzen (Karte duplizieren, Symbol „Dokument mit Haken“, Link `/nis2-check/`).
- **Lexikon-Begriff NIS2**: Vorhandene Begriffe werden beim Import nicht überschrieben. Darum einmal unter **IT-Lexikon → NIS2**
  als „passende Seite“ **NIS2-Check** wählen (bisher: IT-Risikoanalyse).
- **Cookie-Richtlinie**: Die bisherige Seite `/cookie-richtlinie/` (Text von Real Cookie Banner) bleibt unverändert. Sie steht jetzt
  in der Fußzeile unter Rechtliches, und solange Real Cookie Banner aktiv ist, auch der Link **„Cookie-Einstellungen“**
  (öffnet den Cookie-Dialog, damit Besucher ihre Einwilligung jederzeit ändern können). Beides kommt mit dem Häkchen
  „Hauptmenü … anlegen“ ins Menü „ME-IT Rechtliches“. Wer das Menü selbst pflegt: unter Design → Menüs einen individuellen
  Link mit der Adresse `#consent-change` ergänzen. Anderes Cookie-Plugin: Filter `meit_consent_link`.
- Per WP-CLI: `wp meit import --overwrite --skip-media --skip-glossary --pages=nis2-check,it-sicherheit-testen,edr-mdr-soc,it-notfall`

**Update auf 2.6:** Theme-ZIP hochladen („Aktuelle Version ersetzen“), dann unter **Design → ME-IT Inhalte**:
- bei den Seiten nur **IT-Sicherheit selbst testen**, **Phishing-Test** und **Passwort-Check** anhaken, dazu
  **„Hauptmenü … anlegen“** (bringt den Menüpunkt „Kostenlose Sicherheits-Tools“); die übrigen Häkchen entfernen → Inhalte einrichten.
  Wer das Hauptmenü selbst angepasst hat, lässt das Menü-Häkchen weg und fügt die Seite unter Design → Menüs von Hand ein.
- Optional: Im Ratgeber-Artikel „Phishing erkennen“ nach dem Tipp-Kasten einen Satz mit Link auf `/phishing-test/` ergänzen.
  Neu angelegte Artikel enthalten ihn schon; unveränderte Artikel lassen sich per WP-CLI mit `--posts --overwrite-posts` neu einspielen.
- Per WP-CLI: `wp meit import --overwrite --skip-media --skip-glossary --pages=it-sicherheit-testen,phishing-test,passwort-check`

**Update auf 2.5:** Theme-ZIP hochladen („Aktuelle Version ersetzen“), dann unter **Design → ME-IT Inhalte**:
- bei den Seiten nur **IT-Lexikon** anhaken, außerdem **„IT-Lexikon: 48 fertige Begriffe anlegen“** und **„Hauptmenü … anlegen“**;
  die übrigen Häkchen (Bilder, Ratgeber-Artikel, Startseite festlegen …) entfernen → Inhalte einrichten.
  Vorhandene Begriffe werden dabei nicht überschrieben.
- **Ausfallkosten-Rechner**: Wer Startseite und IT-Risikoanalyse bisher nicht selbst geändert hat, kann beide Seiten mit
  „überschreiben“ neu einspielen. Sonst im Editor an passender Stelle + → „ME-IT Baukasten“ → **„Ausfallkosten-Rechner“** einfügen
  (oder Vorlage „Ausfallkosten-Rechner“) – so bleiben eigene Änderungen erhalten.
- Per WP-CLI: `wp meit import --overwrite --pages=it-lexikon --skip-media`
- Erklär-Kästchen im Text abschalten: Customizer → „ME-IT SEO & Effekte“ → „Fachbegriffe im Text erklären“.

**Update auf 2.4:** Theme-ZIP hochladen („Aktuelle Version ersetzen“) – fertig, kein Import nötig. Danach eingeloggt eine
Seite ansehen und mit der Maus über einen Abschnitt fahren.

**Update auf 2.3:** Theme-ZIP hochladen („Aktuelle Version ersetzen“) – fertig, ein neuer Import ist nicht nötig.
- Das Logo kommt jetzt aus dem Theme (Original-Datei, scharf auf allen Bildschirmen). Ist unter Design → Customizer →
  Website-Informationen noch ein **eigenes Logo** eingetragen, hat dieses Vorrang. Für das neue, scharfe Logo dort
  „Entfernen“ klicken – oder bewusst ein anderes Logo eintragen.
- Neuer Menüpunkt links im Admin: **„ME-IT Baukasten“** – der Einstieg für alle Änderungen an der Website.
- Nach dem Update einmal den Cache leeren (Plugin/Cloudflare), damit Kopfleiste und Vorschaubild neu geladen werden.

**Update auf 2.2:** Theme-ZIP hochladen („Aktuelle Version ersetzen“), dann unter Design → ME-IT Inhalte:
- Seiten **IT-Notfall**, **Ratgeber** und **Startseite** anhaken, **„überschreiben“** und **„Menüs anlegen“** anhaken
  (Ratgeber wird automatisch als Beitragsseite eingestellt, wenn noch keine festgelegt ist).
- **„Ratgeber-Artikel anlegen“** bleibt angehakt: Die drei Artikel kommen als **Entwurf**. Bitte unter Beiträge lesen,
  bei Bedarf anpassen und dann veröffentlichen. (Oder „sofort veröffentlichen“ anhaken.)
- Per WP-CLI: `wp meit import --overwrite --skip-media --pages=__front,it-notfall,ratgeber --posts`
  (mit `--publish-posts` direkt veröffentlicht, mit `--overwrite-posts` vorhandene Artikel ersetzen, mit `--skip-posts` ohne Artikel).
- **Wichtig:** Ältere Importe konnten in einigen Block-Einstellungen Sonderzeichen verlieren (z. B. Klassen wie
  `meit-stats--giant`, `<em>` in Überschriften). Das ist in 2.2 behoben. Wer alle Seiten einmal mit „überschreiben“ neu
  einspielt, repariert solche Stellen – der alte Stand bleibt als Revision erhalten.
- Als Autor der Artikel erscheint immer der **Gründer aus dem Customizer** (ME-IT Firmendaten), nicht der WordPress-Benutzer;
  `/author/…` leitet auf „Über uns“ weiter, damit kein Benutzername öffentlich wird.

**Update auf 2.1:** Theme-ZIP hochladen, dann unter Design → ME-IT Inhalte **Startseite** und **Über uns** mit
„überschreiben“ ausführen (dort ist die neue Einzugsgebiet-Karte eingebaut) – oder
`wp meit import --overwrite --skip-media --pages=__front,about`. Neue Schalter im Customizer: unter „ME-IT SEO & Effekte“
**Intro**, **Dachzeilen-Decoder** und **Hintergrundvideo**; unter „ME-IT Firmendaten“ **Zusätzlich geschlossen
(Betriebsurlaub)** für den Live-Status.

**Update auf 2.0:** Theme-ZIP hochladen („Aktuelle Version ersetzen“), dann unter Design → ME-IT Inhalte mit
„überschreiben“ und „Menüs anlegen“ die Seiten **Startseite**, **Dienstleistungen**, **Privatkunden**, **Über uns**,
**Hardware-Verkauf** und **IT-Risikoanalyse** ausführen (Bilder übernehmen anhaken) – oder
`wp meit import --overwrite --pages=__front,services,privatkunden,about,hardware-verkauf,it-risikoanalyse-fuer-unternehmen`.
Die bisherigen Inhalte bleiben als Revision erhalten. Weiches Scrollen und Cursor-Begleiter lassen sich unter
Customizer → ME-IT SEO & Effekte abschalten.

**Update von 1.2 auf 1.3:** Theme-ZIP hochladen („Aktuelle Version ersetzen“), dann unter Design → ME-IT Inhalte die Seiten
**IT-Sicherheits-Check** und **EDR, MDR & SOC** (mit „überschreiben“) sowie **Menüs anlegen** ausführen –
oder `wp meit import --overwrite --pages=it-sicherheitscheck,edr-mdr-soc`.

## Cloudflare Turnstile einrichten (Spam-Schutz, empfohlen)

Turnstile ist kostenlos und braucht ein Cloudflare-Konto. Die Website muss dafür **nicht** über Cloudflare laufen.

1. Im Cloudflare-Dashboard links **Turnstile** öffnen → **Add widget**.
2. **Widget name**: z. B. „meit.at Formulare“ · **Region**: **Rest of World** (lässt sich später nicht ändern) ·
   **Hostname management**: `meit.at` (und `www.meit.at`, falls die Website auch so erreichbar ist) ·
   **Widget mode**: **Managed** (empfohlen: meist unsichtbar, nur bei Verdacht ein Kästchen).
3. **Create** – danach werden **Site Key** und **Secret Key** angezeigt.
4. In WordPress: **Design → Customizer → „ME-IT Spam-Schutz (Cloudflare)“** → beide Schlüssel eintragen → Veröffentlichen.
   Sicherer für den Geheimschlüssel: statt im Customizer in der `wp-config.php` eintragen –
   `define( 'MEIT_TURNSTILE_SITEKEY', '…' );` und `define( 'MEIT_TURNSTILE_SECRET', '…' );`
5. **Testanfrage schicken** (Anfrage-Assistent und Rückruf). In der Mail steht unten
   „Spam-Schutz: Cloudflare Turnstile bestanden.“ – dann läuft alles. Ist der KI-Assistent eingeschaltet, eine Frage
   im Chat stellen: Kommt die Antwort, hat die Prüfung geklappt (Einstellungen → KI-Assistent zählt abgewehrte Versuche).
6. **Datenschutzerklärung**: Bestehende Seiten ändern sich nicht von selbst. Nach dem Einschalten im Editor der
   Datenschutzerklärung die Vorlage „Datenschutz: Abschnitt ‚Technik dieser Website‘“ erneut einfügen und den Absatz
   **„Spam-Schutz (Cloudflare Turnstile)“** sowie den geänderten Satz unter „Keine Tracking-Cookies durch das Theme“
   übernehmen. Der Absatz nennt Anbieter, verarbeitete Daten (laut Cloudflare: IP-Adresse, Browserkennung,
   TLS-Merkmale, Website), Zweck, Rechtsgrundlage und die USA-Übermittlung (Cloudflare ist nach dem EU-US Data Privacy
   Framework zertifiziert). Wie beim Impressum gilt: ein sorgfältiger Entwurf, keine Rechtsberatung.
7. **Cookie-Banner** (Real Cookie Banner): Cloudflare Turnstile als **essenziellen** Dienst eintragen (Zweck:
   Schutz der Formulare und des Chats vor Spam). Das Skript lädt ohnehin erst, wenn jemand ein Formular benutzt oder den Chat startet.

Gut zu wissen:
- **Zum Ausprobieren auf Staging** gibt es Testschlüssel von Cloudflare, die überall funktionieren:
  Site Key `1x00000000000000000000AA`, Secret Key `1x0000000000000000000000000000000AA` (besteht immer).
  Auf der Live-Website unbedingt die echten Schlüssel verwenden.
- Setzt ein Sicherheits-Plugin eine **Content-Security-Policy**, dort `https://challenges.cloudflare.com` bei
  `script-src` und `frame-src` erlauben.
- Im Cloudflare-Dashboard zeigt Turnstile, wie viele Prüfungen bestanden wurden und wie viele Bots abgewiesen wurden.
- Für Entwickler: Filter `meit_turnstile_active`, `meit_turnstile_hostnames` (zusätzliche Domains) und
  `meit_cloudflare_ranges` (Cloudflare-Netze für die Besucher-IP, Stand Dezember 2026).

## KI-Assistent einrichten (optional)

Der Chat ist ausgeschaltet, bis Sie ihn einrichten. Er nutzt **Claude von Anthropic** über die API. Der API-Schlüssel bleibt
auf Ihrem Server; Besucher sprechen nur mit WordPress.

1. Bei Anthropic ein Konto für Entwickler anlegen und in der **Claude Console** unter „API Keys“ einen Schlüssel erzeugen.
   Dort gleich ein **monatliches Ausgabenlimit** setzen (z. B. 30 USD).
2. Schlüssel am besten in die `wp-config.php` schreiben – dann liegt er nicht in der Datenbank:
   `define( 'MEIT_CLAUDE_API_KEY', 'sk-ant-…' );`
   Alternativ: **Einstellungen → KI-Assistent** → Feld „Claude-API-Schlüssel“.
3. **Einstellungen → KI-Assistent**: „Chat einschalten“ anhaken, Modell wählen, speichern, **„Verbindung testen“**.
   Unter „Anweisung an den Assistenten ansehen“ sehen Sie genau, was die KI über ME-IT weiß.
4. **Aktuelle Hinweise** nutzen, z. B. für Betriebsurlaub oder Notfallnummern – das steht dann sofort im Wissen.
5. **Datenschutz**: Die Vorlage „Datenschutz: Technik dieser Website“ enthält jetzt Absätze zu KI-Chat, Rückruf und Check.
   In die Datenschutzerklärung übernehmen und prüfen lassen. Prüfen, dass für Ihr Anthropic-Konto ein
   Auftragsverarbeitungsvertrag (DPA) gilt.

So funktioniert er:

- **Wissen**: Firmendaten aus dem Customizer und alle Seiten aus den Menüs („Kurz gesagt“, FAQ, Text; rund 13.000 Tokens).
  Wird automatisch neu aufgebaut, wenn Sie eine Seite, ein Menü oder die Firmendaten ändern.
- **Regeln**: kurze, bodenständige Antworten auf Deutsch (oder in der Sprache des Besuchers), keine erfundenen Preise oder
  Zusagen, bei Hackerverdacht zuerst die Sofortmaßnahmen und dann die Telefonnummer, fragt nie nach Passwörtern.
- **Pflichten**: KI-Hinweis vor dem ersten Satz (EU AI Act, Art. 50), Einwilligung per Klick, Verlauf nur 2 Stunden auf dem
  Server und bis zum Schließen des Tabs im Browser.
- **Schutz**: Limits pro Gespräch (16), pro Besucher und Tag (30), pro Stunde (120) und pro Monat (1.000 Antworten, danach
  zeigt der Chat die Telefonnummer). Alles in den Einstellungen änderbar. Honeypot gegen Bots, Anfragen nur von der eigenen Domain.
- **Technik**: Modell **Claude Opus 5.5** (Standard; Sonnet 5.5 und Haiku 5.5 wählbar) mit niedriger Gründlichkeit für
  schnelle Antworten, Prompt-Caching für das Wissen. Lehnt das Modell eine Anfrage aus Sicherheitsgründen ab, beantwortet sie
  automatisch ein anderes Claude-Modell (serverseitige Ausweichlösung, Beta-Funktion von Anthropic; abschaltbar in
  `inc/chat.php`, Eintrag `fallbacks`). Angebunden über die WordPress-HTTP-API statt über das PHP-SDK von Anthropic: Das SDK
  braucht PHP 8.1 und Bibliotheken, die in WordPress mit gleichnamigen Paketen anderer Plugins kollidieren können.

**Was kostet das?** Mit Opus 5.5 grob **1–2 Cent pro Antwort** in einem laufenden Gespräch. Die erste Antwort nach mehr
als 5 Minuten Pause kostet **ca. 8 Cent**, weil das Wissen neu in den Zwischenspeicher geladen wird. Beispiel: 300 Gespräche
mit je 3 Fragen im Monat ≈ 30–35 USD. Sonnet 5.5 kostet etwa die Hälfte, Haiku 5.5 nur einen Bruchteil (antwortet aber
einfacher). Die Einstellungsseite zeigt Verbrauch und geschätzte Kosten je Monat; maßgeblich ist die Abrechnung bei Anthropic.

**Rückruf-Service** (Customizer → ME-IT SEO & Effekte, standardmäßig an): Name, Nummer, Anliegen und Wunschzeit kommen per
E-Mail an die Firmenadresse. Bitte einmal testen – wenn WordPress keine Mails verschickt, ein SMTP-Plugin einrichten.
**Fernwartung**: Link zum Support-Programm im Customizer unter „ME-IT Firmendaten“ eintragen (z. B. TeamViewer QuickSupport).

## Vor dem Livegang bitte prüfen

- **EDR/MDR/SOC**: Der Text ist herstellerneutral. Bitte ergänzen bzw. bestätigen:
  - welcher Partner das 24/7-SOC stellt
  - welche Systeme abgedeckt sind
  - die Preise pro Gerät

  Es sind keine Preise, Reaktionszeiten oder Zertifikate erfunden.
- **Zahlen und Quellen** auf der Security-Seite (Stand Dezember 2026): BK Cybercrime Report 2025, KPMG/KSÖ 2026, Datenschutzbehörde,
  Verizon DBIR 2026, IBM 2026, Sophos 2026, NIS2/NISG 2026, DSGVO.
  - Die Seiten des Bundeskriminalamts und von KPMG ließen sich in der Recherche nicht direkt öffnen. Ihre Zahlen stammen aus Auszügen der dort verlinkten Originale.
  - Bitte in den PDFs stichprobenartig gegenprüfen.
- **Impressum-Entwurf**: Er ist **keine Rechtsberatung**.
  - Zu prüfen: Gewerbewortlaut, Behörde und ob eine Schlichtungsstelle angegeben werden muss. Das ist nur nötig, wenn ihr euch einer angeschlossen habt (§ 19 AStG).
  - Das alte Impressum verwies auf deutsche Gesetze („§ 5 DDG“, „deutsches Urheberrecht“) und nannte die Kammer als Aufsichtsbehörde. Das ist im Entwurf korrigiert.
- **AGB**: Eine eventuelle Verlinkung der OS-Plattform entfernen, denn die Plattform gibt es seit 20.07.2025 nicht mehr.
- **Ratgeber-Artikel** (Entwurf): fachlich gegenlesen, besonders die Fristen im Backup-Artikel (§ 132 BAO 7 Jahre,
  § 51 ÄrzteG 10 Jahre, Papierkorb-Fristen von OneDrive/SharePoint und Exchange) und die Microsoft-365-Lizenzangaben
  (Stand Dezember 2026). Erst dann veröffentlichen. **IT-Notfall**: die eigene Notfallnummer bzw. Erreichbarkeit
  außerhalb der Bürozeiten prüfen – es ist nichts Zusätzliches versprochen.
- **NIS2-Check** (Rechtsstand Dezember 2026: NISG 2026, BGBl. I Nr. 94/2025, und die WKO-Infoseiten): Er ersetzt keine
  Rechtsberatung, das steht auch im Check. Zur **Registrierungsfrist** sagt das Gesetz „drei Monate ab Inkrafttreten“; die WKO
  nennt auf der Übersichtsseite den **4. Jänner 2027**, in den FAQ den 31.12.2026. Der Text nennt deshalb beides. Bitte vor dem
  Veröffentlichen kurz prüfen. Ändern sich Fristen, Schwellen oder Strafen, die Daten in `inc/nis2.php` (Zeitleiste
  `data-date`, Ergebnis-Texte, Regel-Tabelle) und in `content/page-nis2-check.php` (Fristen-Tabelle, FAQ) anpassen.
- **KI-Assistent** (falls eingeschaltet): ein paar typische Fragen stellen und die Antworten prüfen, Datenschutzerklärung
  ergänzen, Ausgabenlimit bei Anthropic setzen. **Rückruf**: einmal selbst einen Rückruf anfordern und prüfen, ob die Mail ankommt.
- **Cloudflare Turnstile**: echte Schlüssel eingetragen (keine Testschlüssel), Testanfrage zeigt „Turnstile bestanden“, Datenschutz-Absatz übernommen, im Cookie-Banner als essenziell eingetragen.
- **E-Mail-Check**: einmal die eigene Domain und ein, zwei Kundendomains prüfen und die Bewertung mit dem eigenen Wissen vergleichen. Die Texte zu Google (seit Februar 2024) und Microsoft (seit Mai 2025, Großversender an Outlook.com) und zu RFC 9989 (DMARC, Mai 2026) sind Stand Dezember 2026. Für Entwickler: Selektoren, Anbieter-Liste und Grenzen über die Filter `meit_mailcheck_selectors`, `meit_mailcheck_providers` und `meit_mailcheck_limits`.
- **Website-Check**: die eigene Website und ein, zwei Kundenseiten prüfen und die Bewertung mit dem eigenen Wissen vergleichen. Die Texte zu den Zertifikats-Laufzeiten (CA/Browser-Forum SC-081: 200 Tage ab 15. März 2026, 100 Tage ab März 2027, 47 Tage ab März 2029), zu Let’s Encrypt (keine Ablauf-Mails seit Juni 2025) und die PHP-Supportdaten sind Stand Dezember 2026 – die PHP-Tabelle einmal im Jahr nachziehen (Filter `meit_webcheck_php_eol`). Für Entwickler: Grenzen, Zertifikatsbündel und erlaubte Adressen über `meit_webcheck_limits`, `meit_webcheck_cafile` und `meit_webcheck_ip_allowed`.
- **Support-Ende-Check**: einmal im Jahr (am besten im Dezember) die Termine in `inc/lifecycle.php` mit den Lifecycle-Seiten von Microsoft vergleichen – vor allem die neue Windows-11-Version (erscheint jeweils im Herbst, Home/Pro 24 Monate, Enterprise/Education 36 Monate) und neue ESU-Angebote – und `stand` anpassen. Die VMware-ESXi-Termine stammen aus Übersichten von Drittanbietern, nicht direkt von Broadcom: vor dem Veröffentlichen bitte mit dem Broadcom-Portal abgleichen.
- **Sicherheitswarnungen**: die Seite einmal aufrufen und prüfen, ob die Liste erscheint (beim allerersten Aufruf holt die Website die Meldungen sofort, das dauert ein, zwei Sekunden). Titel und kurze Auszüge stammen von CERT.at und sind mit Quelle und Link gekennzeichnet; wer nur Titel zeigen möchte, schaltet im Block „Kurze Auszüge aus der Meldung“ aus. Die Kennzeichen („wird ausgenutzt“, CVSS, Themen) erstellt das Theme automatisch aus Titel und Text – maßgeblich bleibt die Meldung auf cert.at.
- **Backup-Check**: einmal mit der eigenen Sicherung und mit einem typischen Kunden durchspielen und prüfen, ob Einstufung und Empfehlungen zum eigenen Angebot passen. Die Zahlen zu Microsoft 365 (gelöschte Mails 14 Tage, höchstens 30; Papierkorb OneDrive/SharePoint 93 Tage) sind Stand Dezember 2026. Die Wiederherstellungszeiten sind reine Übertragungszeiten (1 TB = 1.000 GB) und als Untergrenze gekennzeichnet.
- **Anfrage-Assistent**: eine Testanfrage mit „Heute noch“ und eine ohne schicken, Mail und Betreff prüfen; „Antworten“ muss an die Test-Adresse gehen. Die Themen-Kacheln lassen sich für Entwickler über den Filter `meit_anfrage_topics` ändern.

## Platz 1 in Salzburg – was die Website kann und was zusätzlich zählt

Die Website ist technisch und inhaltlich auf Auffindbarkeit gebaut. Eine Platzierung garantieren kann niemand. Für lokale
Suchen („IT-Betreuung Hallein“, „IT-Dienstleister Salzburg“) und KI-Antworten zählen außerdem:

1. **Google-Unternehmensprofil** vollständig pflegen:
   - Kategorien „IT-Dienstleister“ und „Computer-Reparaturservice“
   - Leistungen, Öffnungszeiten und echte Fotos
   - regelmäßig Beiträge veröffentlichen
2. **Echte Google-Bewertungen** aktiv einholen: nach jedem erledigten Auftrag den Bewertungslink schicken und jede Bewertung beantworten.
3. **Gleiche Firmendaten überall** (Name, Adresse, Telefon), z. B. bei WKO Firmen A-Z, Herold, Bing Places, Apple Business Connect und LinkedIn.
4. **Erwähnungen und Links aus der Region**: Referenzkunden, Vereine, Gemeinde, Kooperationspartner (Praxissoftware-Hersteller, Securepoint-Partnerliste).
5. **Search Console und Bing Webmaster Tools** einrichten (z. B. über AIOSEO) und die Sitemap einreichen.
6. **Cloudflare**: Unter „AI Crawl Control“ bzw. „Block AI bots“ prüfen, dass KI-Crawler (GPTBot, ClaudeBot, PerplexityBot …) **nicht blockiert** sind. Cloudflare blockiert sie bei neuen Domains standardmäßig, und dann kann die Seite in KI-Antworten nicht auftauchen.
7. **Regelmäßig Neues**: Der Ratgeber ist dafür vorbereitet – z. B. ein kurzer Artikel pro Monat zu echten Fragen aus dem Alltag,
   geschrieben von Michael. Aufbau wie die drei Beispiel-Artikel: zuerst die kurze Antwort, dann Schritte, Checkliste, FAQ.

## Im Editor arbeiten

- **Startpunkt**: Menüpunkt **„ME-IT Baukasten“** links im Admin. Dort stehen alle Seiten mit „Bearbeiten“, die
  Schnellzugriffe und eine Kurzanleitung. Auf der Website selbst (eingeloggt): oben in der Leiste „Im Baukasten bearbeiten“.
- **Direkt auf der Website**: eingeloggt mit der Maus über einen Abschnitt fahren → „Abschnitt bearbeiten“. Funktioniert auf
  allen Seiten und Ratgeber-Artikeln. Abschalten für alle per Filter `add_filter( 'meit_frontend_edit', '__return_false' );`.
- **Seitenvorlagen**: ME-IT Baukasten → „Neue Seite aus Vorlage“. Die Seite kommt als Entwurf; erst alle „[Hier: …]“ ersetzen,
  dann veröffentlichen (der Editor zählt mit). Eigene Vorlagen lassen sich über den Filter `meit_page_templates` ergänzen
  (`content/templates.php`).
- **Baukasten-Panel**: Block auswählen → Seitenleiste → „ME-IT: Animation & Sichtbarkeit“. Gestrichelter Rahmen im Editor:
  türkis = Animation gesetzt, orange = nur auf einem Gerätetyp sichtbar.
- **Symbole**: Karte auswählen → „ME-IT: Symbol der Karte“.
- **Eigene Blöcke**: + → „ME-IT Baukasten“ (Ansprechpartner, Kontaktkarte, Formular, Google-Bewertungen, Google-Karte, Tabs,
  IT-Sicherheits-Check, NIS2-Check, Phishing-Test, Passwort-Check, Ausfallkosten-Rechner, IT-Lexikon, Impressum-Angaben). **Vorlagen**:
  + → Vorlagen → ME-IT (32 Stück, u. a. Tabs, Kundenstimmen, Karte, Sektion mit Welle, Sicherheits-Check, NIS2-Check, Phishing-Test).
- **IT-Lexikon**: Menüpunkt **„IT-Lexikon“** links im Admin (oder Baukasten → „IT-Lexikon pflegen“). Jeder Begriff hat
  „Kurz erklärt“ (ein, zwei Sätze, erscheint im Erklär-Kästchen), den ausführlichen Text, **andere Schreibweisen** (mit Komma
  getrennt, z. B. „2FA, MFA“) und eine **passende Seite**. Häkchen „Auf anderen Seiten im Text erklären“ entfernen, wenn ein Begriff nur im Lexikon
  stehen soll. Pro Seite werden höchstens 6 Begriffe erklärt, jeder nur beim ersten Vorkommen, nie in Überschriften, Buttons,
  Links, Formularen oder Tabellenköpfen und nicht auf der Seite, auf die der Begriff selbst verweist. Für Entwickler: Filter `meit_lexikon_tips`
  (`false` = aus), `meit_lexikon_max_tips`, `meit_lexikon_page_slug`, `meit_search_items`.
- **Ausfallkosten-Rechner**: Block-Einstellungen rechts: Überschrift, Einleitung, Startwerte (Mitarbeitende, Stundensatz,
  Umsatz, Dauer) und der Button zur Risikoanalyse. Die Rechnung ist bewusst einfach und transparent
  (Personen × Stundensatz × Dauer × Anteil Stillstand + Umsatz × Dauer) – es werden keine Daten gespeichert oder gesendet.
- **Phishing-Test**: + → „ME-IT Baukasten“ → **„Phishing-Test“** (oder Vorlage). Rechts: Überschrift, Einleitung,
  Überschrift-Ebene, Button „Schulung anfragen“ im Ergebnis. Im Editor erscheinen die ersten zwei Nachrichten als Vorschau.
  Die Nachrichten selbst stehen in `inc/phishing.php`; Entwickler können sie über den Filter `meit_phishing_items` ändern
  oder ergänzen (Warnzeichen im Text mit `[[1|markierter Text]]` auszeichnen). Bitte nur erfundene Namen und Adressen verwenden.
- **Passwort-Check**: + → „ME-IT Baukasten“ → **„Passwort-Check“** (oder Vorlage). Rechts: Überschrift, Einleitung,
  Überschrift-Ebene, Generator ein/aus. Die Schätzung rechnet mit 10 Milliarden Versuchen pro Sekunde (ungünstiger Fall)
  und steht als Hinweis unter dem Ergebnis. Eingaben werden weder gesendet noch gespeichert.
- **NIS2-Check**: + → „ME-IT Baukasten“ → **„NIS2-Check“** (oder Vorlage). Rechts: Überschrift, Einleitung, Überschrift-Ebene,
  Button „Technische Umsetzung besprechen“ im Ergebnis. Im Editor erscheint die erste Frage als Vorschau. Sektoren, Suchwörter
  und Hinweise stehen in `inc/nis2.php` (Filter `meit_nis2_sectors`), die Texte für Countdown und Größen im Filter
  `meit_nis2_config`. Die Einstufung selbst (§ 24 NISG 2026) rechnet `assets/js/nis2.js`.
- **Tools-Stylesheet** (`tools.css`) lädt nur auf Seiten mit Phishing-Test, Passwort-Check oder NIS2-Check (Filter `meit_tools_blocks`).
  Brotkrumen der Tool-Seiten: Filter `meit_breadcrumb_tools`. Monatsnamen im Datum: Filter `meit_month_names`.
- **Chat oder Rückruf aus dem Text öffnen**: einen ganz normalen Button mit dem Link `#ki-assistent` bzw. `#rueckruf` anlegen.
- **Motion 2.0 im Editor**:
  - Animations-Panel: neu „Wörter nacheinander“ (Überschriften), „Enthüllen mit Maske“ (Bilder), „Text füllt sich beim
    Scrollen“, „Magnetisch“ (Buttons).
  - Block-Stile für Gruppen: „Farbwechsel“, „Statement“, „Horizontal scrollen“, „Stapel-Karten“. Für Absätze:
    „Riesen-Laufschrift“ (Begriffe mit · trennen) und „Statement groß“.
  - Block „Leistungsliste groß“: Liste der Seiten per Slug, die Bilder sind die Beitragsbilder.
  - Vorlagen: Statement, Laufschrift hell/dunkel (im hellen Farbstil: auf Türkis), Leistungsliste, Horizontal-Scroll, Stapel-Karten, Große Zahlen.
  - **Große Zahlen nur mit echten Werten** – keine geschätzten Kundenzahlen oder Prozentangaben.
- **Einzugsgebiet-Karte**: + → „ME-IT Baukasten“ → „Einzugsgebiet-Karte“ oder Vorlage „Einzugsgebiet-Karte“. Orte und
  Koordinaten stehen in `inc/area-map.php` (Funktion `meit_area_places`, per Filter erweiterbar).
- **Live-Status**: rechnet mit den Öffnungszeiten aus dem Customizer („Öffnungszeit Mo–Do“ / „Fr“ im Format 07:30-16:30).
  Ohne JavaScript bleibt er verborgen; dann stehen nur die normalen Öffnungszeiten da.
- **Hintergrundvideo**: kurz (10–20 s), stumm, MP4, möglichst unter 8 MB. Am besten ruhige Bilder (Serverraum, Hände an
  der Tastatur, Hallein von oben). Personen nur mit deren Einverständnis.
- **Form-Übergänge**: Sektion (Gruppe) auswählen → „ME-IT: Animation & Sichtbarkeit“ → „Übergang zur Nachbar-Sektion“.
- **Kundenstimmen**: nur echte Zitate mit Einverständnis der Kunden verwenden (Vorlage „Kundenstimmen“).
- **Block-Stile**:
  - Gruppe: Sektion (weiß/hellgrau/dunkel – im hellen Farbstil „helltürkis“), Karte, Glas-Karte
  - Liste: Häkchen-Liste
  - Bild: Zoom beim Scrollen
- **Seitenkopf je Seite**: Feld „ME-IT: Seitenkopf & SEO“ unter dem Editor. Das **Beitragsbild** wird zum Hintergrund im Seitenkopf.
  **„Grafik im Seitenkopf (rechts)“** wählt das Bild rechts: Radar, IT-Notfall, Sicherheits-Check, Phishing, Passwort, NIS2,
  Werkzeugkasten, Visitenkarte (Über uns) oder Kontakt-Wochenplan – oder „Keine Grafik“. Standard: automatisch passend zur Seite
  (Security-Kopf sonst Radar, Standard-Kopf sonst das Symbol der Leistung).
  **„Foto frei zeigen“** ist für eigene Fotos gedacht: kein Symbol, das Beitragsbild bleibt rechts klar sichtbar, am Handy als
  Bildstreifen unter dem Text. Tipp für eigene Fotos: quer fotografieren (16:9 oder 3:2), Hauptmotiv eher rechts, mindestens
  1600 Pixel breit; Bildschirme vorher entsperrt oder ausgeschaltet, keine Kundendaten oder Passwörter im Bild.
- **FAQ**: Details-Blöcke in einer Gruppe mit Klasse `meit-faq`. Daraus entsteht automatisch das FAQ-Schema.
- **Menü**: Design → Menüs. Klassen am Menüpunkt:
  - `mega`: Mega-Menü
  - `icon-radar`: Symbol
  - `badge-neu`: „Neu“-Etikett
  - `menu-cta`: Menüpunkt als Button
  - `menu-highlight`: hervorgehobener Menüpunkt

## Aufbau

```
meit/
  style.css, theme.json, functions.php, header.php, footer.php, page.php, …
  page-templates/   Landingpage (ohne Kopf), Rechtstext
  template-parts/   Seitenköpfe (hero-*.php, Grafiken hero-visual-*.php), Kontaktband, Autorbox, Beitragsliste, Kontakt-Button, Fenster für Chat/Rückruf
  inc/              options (Customizer), setup, menu, template-tags (+ Live-Status), meta-boxes, seo (+ llms.txt),
                    shortcodes, blocks (Stile/Vorlagen), builder (Baukasten), media, importer,
                    chat (KI-Assistent + Rückruf), check (IT-Sicherheits-Check), area-map (Einzugsgebiet-Karte),
                    search (Schnellsuche + Suchindex), blog (Ratgeber: Karten, Inhaltsverzeichnis, Lesezeit, Block),
                    baukasten (Admin-Zentrale, Bearbeiten auf der Website, Seitenvorlagen),
                    lexikon (IT-Lexikon: Begriffe, Block, Erklär-Kästchen), ausfall (Ausfallkosten-Rechner),
                    phishing (Phishing-Test), passwort (Passwort-Check + Generator), nis2 (NIS2-Check),
                    mailcheck (E-Mail-Check: SPF, DKIM, DMARC), webcheck (Website-Check: HTTPS, Zertifikat, Header),
                    lifecycle (Support-Ende-Check: Termine, Block), warnungen (CERT.at-Warnungen: Abruf, Cache, Block),
                    backup (Backup-Check: Speicherorte, Fragen, Block), profil (Sicherheitsprofil: Block, Texte),
                    story (Scroll-Story: stehende Grafik, Schritte ziehen vorbei),
                    werkzeuge (Werkzeug-Vitrine: alle Selbsttests als Kacheln mit Live-Vorschau, Block),
                    anfrage (Anfrage-Assistent), cloudflare (Turnstile)
  content/          Seiteninhalte als Blöcke: pages.php, page-*.php, posts.php (Ratgeber-Artikel), extras.php (Kurz gesagt/Tipps/Bilder),
                    legal.php (Impressum-Entwurf, Datenschutz-Baustein), templates.php (Seitenvorlagen), glossary.php (IT-Lexikon),
                    helpers.php, media/ (WebP + media.json)
  assets/           css (content, main, motion, light [heller Farbstil], editor, chat, admin, frontend-edit, lexikon, tools, profil, story, werkzeuge),
                    js (main, motion, editor, editor-checks, frontend-edit, chat, check, search, lexikon, ausfall,
                        phishing, passwort, nis2, mailcheck [auch für den Website-Check], lifecycle, warnungen, backup, profil, story, vendor/lenis),
                    fonts, icons, img
```

Lenis (weiches Scrollen) steht unter MIT-Lizenz, die Lizenzdatei liegt unter `assets/js/vendor/lenis-LICENSE.txt`.

Anforderungen: WordPress ab 6.5, PHP ab 7.4. Getestet mit WordPress 6.9 und PHP 8.3.
