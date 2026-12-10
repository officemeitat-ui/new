<?php
/**
 * Neue Seite: Passwort-Check mit Passphrasen-Generator.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Passwort-Check',
	'excerpt' => 'Kostenloser Passwort-Check: Wie lange bräuchte ein Angreifer, um Ihr Passwort zu knacken? Mit Tipps und Generator für sichere Passphrasen. Alles läuft nur im Browser.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Selbsttest · sofort',
		'_meit_hero_title' => 'Passwort-Check: <em>Wie lange hält Ihr Passwort?</em>',
		'_meit_hero_lead'  => 'Tippen Sie ein Passwort ein und sehen Sie sofort, wie schnell es geknackt wäre und wie Sie in einer Minute ein viel stärkeres bekommen. Nichts davon verlässt Ihren Browser.',
		'_meit_cta1_text'  => 'Jetzt testen',
		'_meit_cta1_url'   => '#check',
		'_meit_seo_title'  => 'Passwort-Check: Wie sicher ist mein Passwort? | ME-IT Hallein',
		'_meit_meta_desc'  => 'Passwort testen: Wie lange bräuchte ein Angreifer? Kostenloser Check mit Tipps und Passphrasen-Generator, läuft nur im Browser. Von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Der <strong>Passwort-Check</strong> von ME-IT schätzt, wie lange ein Angreifer bräuchte, um ein Passwort durch Ausprobieren zu knacken. Er erkennt häufige Passwörter, Namen, Wörter, Jahreszahlen und Tastaturfolgen wie „qwertz“ (genau das, was Angreifer zuerst probieren) und gibt konkrete Tipps. Dazu gibt es einen Generator für Passphrasen aus zufälligen Wörtern. Die Prüfung läuft nur in Ihrem Browser; es wird nichts übertragen oder gespeichert.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/passwort-check', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Warum „Sommer2026!“ kein gutes Passwort ist', 'Es enthält Groß- und Kleinbuchstaben, Ziffern und ein Sonderzeichen. Trotzdem ist es in Sekunden geknackt.' ),
				meit_b_text(
					array(
						meit_b_p( 'Angreifer raten nicht Zeichen für Zeichen. Sie arbeiten mit Listen: Millionen bereits geleakter Passwörter, Wörterbücher, Vornamen, Jahreszahlen und typische Muster wie „Wort, Jahr, Ausrufezeichen“. Wer einem dieser Muster folgt, ist früh dran, egal, wie viele Zeichenarten im Passwort stecken.' ),
						meit_b_p( 'Zufall und Länge dagegen lassen sich nicht abkürzen. Jedes zusätzliche zufällige Wort vervielfacht die Arbeit. Darum ist eine Passphrase aus sechs zufälligen Wörtern sehr viel stärker als ein kurzes, kompliziertes Passwort und obendrein leichter zu merken.' ),
						meit_b_p( 'Das stärkste Passwort hilft aber wenig, wenn es überall gleich ist. Wird ein Online-Shop gehackt, probieren Angreifer die erbeuteten Zugangsdaten automatisch bei E-Mail, Microsoft 365 und Online-Banking aus. Darum gilt: für jeden Dienst ein eigenes Passwort und für die wichtigen Konten die Zwei-Faktor-Anmeldung.' ),
					)
				),
				meit_b_tip( 'Für Betriebe ist ein gemeinsamer Passwort-Manager der größte Schritt nach vorn: Niemand muss sich mehr Passwörter merken, Zettel am Bildschirm verschwinden, und wenn jemand das Team verlässt, ist klar, welche Zugänge zu ändern sind. Wir helfen gerne bei Auswahl und Einrichtung.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen zum Passwort-Check', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Ist es sicher, hier ein Passwort einzugeben?', 'Die Prüfung läuft vollständig in Ihrem Browser, es wird nichts übertragen oder gespeichert. Trotzdem ist es eine gute Gewohnheit, echte Passwörter nirgends einzutippen, wo es nicht nötig ist. Testen Sie lieber ein ähnliches Passwort nach demselben Muster.' ),
						array( 'Wie lang sollte ein Passwort sein?', 'Mindestens 12 Zeichen, für wichtige Konten wie E-Mail, Microsoft 365 oder den Passwort-Manager selbst besser 16 und mehr. Am einfachsten geht das mit einer Passphrase aus fünf, sechs zufälligen Wörtern.' ),
						array( 'Wie oft sollte ich mein Passwort ändern?', 'Nur bei Anlass: wenn ein Dienst gehackt wurde, Sie das Passwort auf einer verdächtigen Seite eingegeben haben oder es jemand anderer kennt. Vom regelmäßigen Ändern ohne Grund raten inzwischen auch Fachstellen wie das deutsche BSI ab, denn es führt meist zu schwächeren Passwörtern wie „Sommer2025“, „Sommer2026“.' ),
						array( 'Was ist ein Passwort-Manager?', 'Ein Programm, das alle Passwörter verschlüsselt speichert und auf Wunsch sichere neue erzeugt. Sie merken sich nur noch ein einziges, starkes Hauptpasswort, am besten eine Passphrase. Passwort-Manager gibt es für Windows, Mac, iPhone und Android, auch zum gemeinsamen Nutzen im Team.' ),
						array( 'Wie rechnet der Check?', 'Er zerlegt das Passwort in Teile, die ein Angreifer der Reihe nach probieren würde (häufige Passwörter, Wörter, Namen, Jahreszahlen, Folgen wie „1234“), und rechnet für den Rest mit purem Zufall. Angenommen werden 10 Milliarden Versuche pro Sekunde, wie bei einem Angriff auf gestohlene, schwach gespeicherte Passwörter. Das Ergebnis ist eine Schätzung, keine Garantie.' ),
					)
				),
			),
			'mist'
		),
		meit_c_tools_section( array( 'phishing-test', 'it-sicherheitscheck', 'it-lexikon' ) )
	),
);
