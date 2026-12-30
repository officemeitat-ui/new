<?php
/**
 * Entwurf: Impressum nach österreichischem Recht (Stand Dezember 2026).
 *
 * Grundlagen: § 5 E-Commerce-Gesetz (ECG), § 63 Gewerbeordnung (GewO),
 * § 25 Mediengesetz (Offenlegung, „kleine Website“). Einzelunternehmen ohne
 * Firmenbuch-Eintragung – § 14 UGB entfällt. Kein Link zur EU-OS-Plattform:
 * die Plattform wurde mit 20. Juli 2025 eingestellt (VO (EU) 2024/3228).
 *
 * Die Pflichtangaben kommen aus dem Customizer (Block „Impressum-Angaben“),
 * damit sie mit Fußzeile und Google-Daten übereinstimmen.
 *
 * KEINE Rechtsberatung – vor dem Veröffentlichen prüfen lassen.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/helpers.php';

/**
 * Inhalt der Impressum-Seite (Blöcke).
 *
 * @return string
 */
function meit_content_impressum() {
	return meit_b_join(
		meit_b_h( 'Angaben gemäß § 5 ECG, § 63 GewO und § 25 MedienG' ),
		meit_b_dynamic( 'meit/impressum' ),
		meit_b_h( 'Offenlegung nach § 25 Mediengesetz', 3 ),
		meit_b_p( 'Medieninhaber, Herausgeber und für den Inhalt verantwortlich: ' . esc_html( meit_opt( 'legal_name' ) ) . ', ' . esc_html( meit_address_line() ) . '. Unternehmensgegenstand: ' . esc_html( meit_opt( 'business_purpose' ) ) . '. Die Website informiert über die Leistungen von ' . esc_html( meit_opt( 'company' ) ) . '.' ),
		meit_b_h( 'Haftung für Inhalte', 3 ),
		meit_b_p( 'Die Inhalte dieser Website werden mit größtmöglicher Sorgfalt erstellt und regelmäßig geprüft. Für Richtigkeit, Vollständigkeit und Aktualität können wir dennoch keine Gewähr übernehmen. Fachbeiträge ersetzen keine individuelle Beratung.' ),
		meit_b_h( 'Haftung für Links', 3 ),
		meit_b_p( 'Diese Website enthält Links zu Websites Dritter. Auf deren Inhalte haben wir keinen Einfluss; verantwortlich ist der jeweilige Anbieter. Zum Zeitpunkt der Verlinkung waren keine Rechtsverstöße erkennbar. Werden uns solche bekannt, entfernen wir den Link umgehend.' ),
		meit_b_dynamic( 'meit/urheberrecht' ),
		meit_b_h( 'Bildnachweise', 3 ),
		meit_b_p( 'Eigene Fotos von ' . esc_html( meit_opt( 'founder' ) ) . ', Unsplash, Pixabay, Canva, ColibriWP; Symbolbilder teilweise mit KI-Werkzeugen erstellt. Logos von Referenzkunden: Rechte bei den jeweiligen Unternehmen.' ),
		meit_b_h( 'Hinweis zum Einsatz von künstlicher Intelligenz', 3 ),
		meit_b_p( 'Beim Erstellen von Symbolbildern und Textentwürfen setzen wir teilweise KI-Werkzeuge ein. Alle Inhalte werden vor der Veröffentlichung von ' . esc_html( meit_opt( 'company' ) ) . ' fachlich geprüft, überarbeitet und freigegeben; die Verantwortung liegt bei uns. Als „Symbolbild“ gekennzeichnete Bilder zeigen keine realen Kunden, Mitarbeitenden oder Situationen.' ),
		meit_b_h( 'Streitbeilegung', 3 ),
		meit_b_p( 'Die EU-Plattform zur Online-Streitbeilegung wurde am 20. Juli 2025 eingestellt; ein Link darauf ist daher nicht mehr vorgesehen. Bei Fragen oder Beschwerden erreichen Sie uns direkt unter den oben genannten Kontaktdaten.' )
	);
}

/**
 * Baustein für die Datenschutzerklärung: was diese Website technisch tut.
 * Ausgegeben vom Block „Datenschutz: Technik dieser Website“ (meit/datenschutz-technik), der bei jedem
 * Seitenaufruf neu gerendert wird: Punkte zu Chat, Rückruf, WhatsApp, Spam-Schutz und Sicherheitsprofil
 * erscheinen nur, solange die Funktion eingeschaltet ist.
 *
 * @param int $level Ebene der Überschrift (2 oder 3).
 * @return string Block-Markup.
 */
function meit_content_privacy_section( $level = 3 ) {
	$turnstile = function_exists( 'meit_turnstile_active' ) && meit_turnstile_active();
	$chat      = function_exists( 'meit_chat_active' ) && meit_chat_active();
	$callback  = function_exists( 'meit_callback_active' ) && meit_callback_active();
	$whatsapp  = '' !== trim( (string) meit_opt( 'whatsapp' ) );
	return meit_b_join(
		meit_b_h( 'Technik dieser Website', 2 === (int) $level ? 2 : 3 ),
		meit_b_list(
			array_values(
				array_filter(
					array(
						'<strong>Schriftarten:</strong> werden direkt von unserem Server geladen; es werden keine Daten an Google Fonts oder andere Schriftanbieter übertragen.',
						'<strong>Keine Tracking-Cookies durch das Theme:</strong> Das Website-Design selbst setzt keine Cookies und lädt keine externen Skripte' . ( $turnstile ? ', mit einer Ausnahme: dem Spam-Schutz von Cloudflare, sobald Sie ein Formular benutzen (siehe unten)' : '' ) . '. Cookies anderer Dienste (z. B. Statistik) werden nur nach Ihrer Einwilligung im Cookie-Banner gesetzt.',
						function_exists( 'meit_profil_url' ) && meit_profil_url() ? '<strong>Sicherheitsprofil der Selbsttests:</strong> Wenn Sie bei einem unserer Selbsttests auf „Im Profil merken“ klicken, speichert Ihr Browser das Ergebnis (Einstufung, Kurzbeschreibung, nächste Schritte, Datum; beim E-Mail- und Website-Check auch die geprüfte Domain) im lokalen Speicher Ihres Geräts (localStorage), damit Sie alle Ergebnisse auf der Seite „IT-Sicherheit selbst testen“ zusammen sehen. Diese Daten bleiben auf Ihrem Gerät und werden nicht an uns übertragen; erst wenn Sie „Ergebnis mit ME-IT besprechen“ wählen, wird eine Zusammenfassung in das Anfrageformular übernommen, die Sie vor dem Absenden ändern oder löschen können. Gespeichert wird nur, weil Sie diese Funktion ausdrücklich anfordern (§ 165 Abs. 3 TKG 2021); wir selbst erhalten diese Daten nicht, es sei denn, Sie schicken sie uns mit einer Anfrage. Mit „Profil löschen“ oder durch Löschen der Website-Daten in Ihrem Browser entfernen Sie alles wieder.' : '',
						'<strong>Einstellungen und Zwischenstände im Browser:</strong> Einige Funktionen merken sich etwas im Speicher Ihres Browsers, nie in einem Cookie und ohne Übertragung an uns: Ihre Wahl „Animationen aus“' . ( function_exists( 'meit_scheme_mode' ) && 'off' !== meit_scheme_mode() ? ' und, wenn Sie umschalten, die helle oder dunkle Ansicht sowie dass der Hinweis dazu schon gezeigt wurde' : '' ) . ' (dauerhaft, im lokalen Speicher) sowie, nur bis Sie den Tab schließen (Sitzungsspeicher), dass die Begrüßungs-Animation schon gezeigt wurde, abgehakte Punkte der IT-Notfall-Checklisten, ' . ( $chat ? 'der Verlauf eines begonnenen Chats, ' : '' ) . 'die Klickstelle für den Übergang zur nächsten Seite und Texte, die Sie aus einem Selbsttest in das Anfrageformular' . ( $chat ? ' oder aus der Suche in den Chat' : '' ) . ' übernehmen. Diese Angaben dienen nur der von Ihnen genutzten Funktion; Sie können sie jederzeit über „Website-Daten löschen“ in Ihrem Browser entfernen.',
						! meit_opt( 'quick_contact' ) ? '' : ( $whatsapp ? '<strong>Kontakt-Button und WhatsApp:</strong> Der Kontakt-Button unten rechts lädt nichts von Dritten. Erst wenn Sie „WhatsApp“ wählen, wird WhatsApp (Meta) geöffnet und es gelten dessen Datenschutzbestimmungen.' : '<strong>Kontakt-Button:</strong> Der Kontakt-Button unten rechts lädt nichts von Dritten; er öffnet nur Ihr Telefon- oder E-Mail-Programm' . ( $callback ? ' oder unser Rückruf-Formular' : '' ) . '.' ),
						'<strong>Google Maps:</strong> Eine Karte von Google Maps wird erst geladen, wenn Sie auf „Karte laden“ klicken (2-Klick-Lösung). Erst dann werden Daten wie Ihre IP-Adresse an Google übertragen (Art. 6 Abs. 1 lit. a DSGVO, Einwilligung durch den Klick). ' . ( function_exists( 'meit_rcb_active' ) && meit_rcb_active() ? 'Erlauben Sie Google Maps in den Cookie-Einstellungen, werden Karten künftig gleich geladen; dort können Sie diese Einwilligung auch jederzeit widerrufen.' : 'Wählen Sie „Karten künftig automatisch laden“, speichert Ihr Browser diese Entscheidung lokal; Sie können sie durch Löschen der Website-Daten im Browser widerrufen.' ) . ' Links auf Google Maps („Route planen“) übertragen erst beim Anklicken Daten.',
						! $chat ? '' : '<strong>KI-Assistent (Chat):</strong> Der Chat-Assistent ist eine künstliche Intelligenz, kein Mensch; darauf weisen wir vor dem ersten Satz hin. Erst nachdem Sie auf „Einverstanden – Chat starten“ klicken, werden Ihre Nachrichten, die aufgerufene Seite und der Zeitpunkt an unseren KI-Dienstleister Anthropic PBC (USA) übermittelt, der daraus die Antwort erzeugt (Art. 6 Abs. 1 lit. a DSGVO; für die Übermittlung in die USA zusätzlich Art. 49 Abs. 1 lit. a DSGVO, sofern kein Angemessenheitsbeschluss greift). Ihre IP-Adresse geben wir dabei nicht weiter. Auf unserem Server bleibt der Gesprächsverlauf höchstens 2 Stunden gespeichert, damit Folgefragen verstanden werden; danach wird er automatisch gelöscht. Zur Abwehr von Missbrauch zählen wir die Anfragen je IP-Adresse; dabei speichern wir nicht die Adresse selbst, sondern nur eine nicht rückrechenbare Prüfsumme (Hash), die nach einem Tag automatisch gelöscht wird (Art. 6 Abs. 1 lit. f DSGVO). Im Browser liegt der Verlauf nur bis zum Schließen des Tabs (Session Storage). Bitte geben Sie im Chat keine Passwörter, Gesundheits- oder Bankdaten ein. Ihre Einwilligung können Sie jederzeit widerrufen, indem Sie den Chat nicht weiter nutzen.',
						! $callback ? '' : '<strong>Rückruf-Wunsch:</strong> Wenn Sie einen Rückruf anfordern, senden wir Name, Telefonnummer, Anliegen, Wunschzeit' . ( $chat ? ' und, nur wenn Sie das anhaken, den bisherigen Chat-Verlauf' : '' ) . ' per E-Mail an unser Büro (Art. 6 Abs. 1 lit. a und b DSGVO). Wir verwenden die Angaben nur für den Rückruf und löschen sie, wenn sie dafür nicht mehr gebraucht werden.',
						'<strong>IT-Sicherheits-Check:</strong> Die Auswertung des Selbsttests passiert ausschließlich in Ihrem Browser. Ihre Antworten werden nicht übertragen' . ( function_exists( 'meit_profil_url' ) && meit_profil_url() ? ' und nur gespeichert, wenn Sie das Ergebnis im Sicherheitsprofil merken (siehe oben).' : ' und nicht gespeichert.' ),
						'<strong>E-Mail-Check:</strong> Für die Prüfung senden Sie die eingegebene Domain (oder E-Mail-Adresse) an unseren Server. Er fragt damit über den DNS-Dienst unseres Hosting-Anbieters öffentliche DNS-Einträge ab und zeigt Ihnen das Ergebnis. Die Domain wird dabei nicht gespeichert und nicht weitergegeben. Zur Abwehr von Missbrauch zählen wir die Prüfungen je IP-Adresse; dabei speichern wir nicht die Adresse selbst, sondern nur eine nicht rückrechenbare Prüfsumme (Hash), die nach einer Stunde automatisch gelöscht wird (Art. 6 Abs. 1 lit. f DSGVO).',
						'<strong>Website-Check:</strong> Für die Prüfung senden Sie die eingegebene Web-Adresse an unseren Server. Er ruft damit, so wie ein Browser, die Startseite und die öffentliche Datei security.txt dieser Website ab und zeigt Ihnen das Ergebnis. Die Adresse und das Ergebnis werden nicht gespeichert und nicht weitergegeben. Die Begrenzung gegen Missbrauch funktioniert wie beim E-Mail-Check: nur mit einer nicht rückrechenbaren Prüfsumme Ihrer IP-Adresse, die nach einer Stunde gelöscht wird (Art. 6 Abs. 1 lit. f DSGVO).',
						function_exists( 'meit_anfrage_active' ) && ! meit_anfrage_active() ? '' : '<strong>Kontaktformular:</strong> Wenn Sie eine Anfrage senden, schicken wir Ihre Angaben per E-Mail an unser Büro: Name, E-Mail-Adresse und Nachricht, falls angegeben auch Telefonnummer, Firma, Thema und der Hinweis, dass es dringend ist, sowie die Seite, von der Sie senden. Auf der Website selbst wird die Anfrage nicht gespeichert. Wir verwenden die Angaben ausschließlich zur Bearbeitung Ihrer Anfrage (Art. 6 Abs. 1 lit. a und b DSGVO) und löschen sie, wenn sie dafür nicht mehr benötigt werden und keine Aufbewahrungspflichten bestehen. Zur Abwehr von Missbrauch zählen wir die Anfragen je IP-Adresse; dabei speichern wir nicht die Adresse selbst, sondern nur eine nicht rückrechenbare Prüfsumme (Hash), die nach einem Tag automatisch gelöscht wird (Art. 6 Abs. 1 lit. f DSGVO).',
						$turnstile ? '<strong>Spam-Schutz (Cloudflare Turnstile):</strong> ' . ( $callback ? 'Das Anfrage- und das Rückruf-Formular' : 'Das Anfrageformular' ) . ( $chat ? ' sowie den KI-Assistenten (Chat)' : '' ) . ' schützen wir mit Cloudflare Turnstile der Cloudflare, Inc., 101 Townsend St, San Francisco, CA 94107, USA. Das Skript dafür wird erst geladen, wenn Sie ein Formular benutzen' . ( $chat ? ' oder den Chat starten' : '' ) . '. Es prüft, ob ein Mensch das Formular ausfüllt' . ( $chat ? ' bzw. den Chat beginnt (beim Chat einmal pro Gespräch)' : '' ) . '; meist geschieht das unsichtbar, manchmal erscheint ein Kästchen zum Anklicken. Dabei verarbeitet Cloudflare technische Merkmale Ihres Zugriffs, etwa Ihre IP-Adresse, die Browserkennung (User-Agent), Merkmale der verschlüsselten Verbindung (TLS) und die Website, auf der das Formular steht. Laut Cloudflare dienen diese Daten nicht dazu, Personen zu identifizieren oder Profile zu bilden, sondern nur dazu, Bots zu erkennen und abzuwehren. Für den Schutz unserer Formulare' . ( $chat ? ' und des Chats' : '' ) . ' handelt Cloudflare als unser Auftragsverarbeiter; Daten, die Cloudflare zur Verbesserung der Bot-Erkennung verwendet, verarbeitet Cloudflare in eigener Verantwortung. Rechtsgrundlage ist unser berechtigtes Interesse, die Formulare' . ( $chat ? ' und den Chat' : '' ) . ' vor Spam und Missbrauch zu schützen (Art. 6 Abs. 1 lit. f DSGVO). Für Übermittlungen in die USA stützt sich Cloudflare auf seine Zertifizierung nach dem EU-US Data Privacy Framework (Art. 45 DSGVO), ersatzweise auf Standardvertragsklauseln. Mehr dazu im Turnstile-Datenschutzhinweis von Cloudflare: https://www.cloudflare.com/turnstile-privacy-policy/' : '',
						'<strong>Server-Protokolle:</strong> Beim Aufruf der Website verarbeitet unser Hosting-Anbieter technisch notwendige Daten (z. B. IP-Adresse, Zeitpunkt, aufgerufene Seite) zur sicheren Bereitstellung (Art. 6 Abs. 1 lit. f DSGVO).',
					)
				)
			),
			'meit-checklist'
		)
	);
}
