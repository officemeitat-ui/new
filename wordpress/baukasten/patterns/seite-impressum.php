<?php
/**
 * Title: Seite: Impressum (Gerüst)
 * Slug: baukasten/seite-impressum
 * Categories: baukasten-seiten, baukasten
 * Keywords: impressum, offenlegung, rechtliches
 * Description: Gliederung für ein österreichisches Impressum. Alle Angaben in eckigen Klammern müssen ersetzt und rechtlich geprüft werden.
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1000
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

$bk_inner  = baukasten_m_ueberschrift( __( 'Impressum', 'baukasten' ), 1 );
$bk_inner .= baukasten_m_absatz( __( 'Informationen und Offenlegung gemäß § 5 ECG, § 14 UGB, § 63 GewO und § 25 MedienG.', 'baukasten' ), 'bk-einleitung' );
$bk_inner .= baukasten_m_ueberschrift( __( 'Unternehmen', 'baukasten' ), 2 );
$bk_inner .= baukasten_m_absatz( __( '[Firmenwortlaut] · [Rechtsform] · [Sitz] · [Straße, PLZ Ort]', 'baukasten' ) );
$bk_inner .= baukasten_m_absatz( __( 'Firmenbuchnummer: [FN …] · Firmenbuchgericht: [Gericht] · UID-Nummer: [ATU…]', 'baukasten' ) );
$bk_inner .= baukasten_m_ueberschrift( __( 'Kontakt', 'baukasten' ), 2 );
$bk_inner .= baukasten_m_block(
	'baukasten/kontakt',
	array(
		'ansicht'        => 'box',
		'zeigeBewertung' => false,
		'zeigeZeiten'    => false,
	)
);
$bk_inner .= baukasten_m_ueberschrift( __( 'Gewerbe und Aufsicht', 'baukasten' ), 2 );
$bk_inner .= baukasten_m_absatz( __( 'Gewerbe: [Gewerbewortlaut] · Mitglied der Wirtschaftskammer [Bundesland] · Gewerbebehörde: [Bezirkshauptmannschaft/Magistrat] · Berufsrecht: Gewerbeordnung (www.ris.bka.gv.at)', 'baukasten' ) );
$bk_inner .= baukasten_m_ueberschrift( __( 'Blattlinie', 'baukasten' ), 2 );
$bk_inner .= baukasten_m_absatz( __( 'Information über die Leistungen des Unternehmens.', 'baukasten' ) );
$bk_inner .= baukasten_m_ueberschrift( __( 'Streitschlichtung', 'baukasten' ), 2 );
$bk_inner .= baukasten_m_absatz( __( '[Hinweis zur Online-Streitbeilegung bzw. Verbraucherschlichtung – bitte aktuell prüfen.]', 'baukasten' ) );

echo baukasten_m_gruppe( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in inc/muster.php maskiert.
	$bk_inner,
	array(
		'tagName'   => 'section',
		'align'     => 'full',
		'className' => 'bk-abschnitt',
	)
);
