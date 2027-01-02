<?php
// Formulare der Website www.cleanos.at: „Angebot anfordern“ (Kontakt) und „Bewerbung“ (Karriere).
//
// Schickt die Angaben als E-Mail an die Empfänger aus privat/einstellungen.php (beim Bau aus
// website/firma.json erzeugt) und leitet auf die Danke-Seite weiter. Am Webspace wird nichts
// gespeichert außer einem kurzlebigen Zähler je (verschlüsselter) IP-Adresse gegen Spam.
// Schutz: verstecktes Feld für Bots, höchstens N Anfragen je Stunde und Adresse, Linkgrenze,
// nur Anfragen von der eigenen Seite, keine Zeilenumbrüche in Mail-Kopfzeilen.
// Ohne JavaScript, mit PHP ab 7.4 (World4You).
declare(strict_types=1);

const CLEANOS_FELDER = [
    'angebot' => [
        'name' => ['Name', 100, true],
        'firma' => ['Firma / Hausverwaltung', 120, false],
        'email' => ['E-Mail', 160, false],
        'telefon' => ['Telefon', 40, false],
        'objektart' => ['Objekt', 60, false],
        'ort' => ['PLZ und Ort des Objekts', 100, false],
        'flaeche' => ['Fläche ca.', 40, false],
        'haeufigkeit' => ['Wie oft', 60, false],
        'nachricht' => ['Nachricht', 4000, false],
    ],
    'bewerbung' => [
        'name' => ['Name', 100, true],
        'telefon' => ['Telefon', 40, true],
        'email' => ['E-Mail', 160, false],
        'wohnort' => ['Wohnort', 100, false],
        'umfang' => ['Gewünschtes Ausmaß', 60, false],
        'ab' => ['Verfügbar ab', 40, false],
        'fuehrerschein' => ['Führerschein B', 20, false],
        'sprachen' => ['Sprachen', 120, false],
        'nachricht' => ['Nachricht', 4000, false],
    ],
];
const CLEANOS_LISTEN = [
    'angebot' => ['leistungen' => 'Gewünschte Leistungen'],
    'bewerbung' => ['zeiten' => 'Mögliche Arbeitszeiten'],
];

/** Text aus dem Formular: nur Zeichenketten, ohne Steuerzeichen (Zeilenumbrüche nur in mehrzeiligen Feldern), gekürzt. */
function cleanos_text($wert, int $max, bool $mehrzeilig = false): string
{
    if (!is_string($wert)) {
        return '';
    }
    if (function_exists('mb_check_encoding') && !mb_check_encoding($wert, 'UTF-8')) {
        $wert = mb_convert_encoding($wert, 'UTF-8', 'ISO-8859-1');
    }
    $wert = str_replace(["\r\n", "\r"], "\n", $wert);
    $wert = preg_replace($mehrzeilig ? '/[^\P{C}\n\t]/u' : '/\p{C}/u', ' ', $wert) ?? '';
    $wert = $mehrzeilig ? preg_replace("/\n{3,}/", "\n\n", $wert) ?? '' : preg_replace('/\s+/u', ' ', $wert) ?? '';
    $wert = trim($wert);
    return function_exists('mb_substr') ? mb_substr($wert, 0, $max) : substr($wert, 0, $max);
}

/**
 * Prüft die Angaben. Ergebnis: art, fehler (Liste), spam (Bot erkannt), name, email, daten (Beschriftung => Wert).
 */
function cleanos_pruefen(array $post): array
{
    $art = is_string($post['art'] ?? null) ? $post['art'] : '';
    $ergebnis = ['art' => $art, 'fehler' => [], 'spam' => false, 'name' => '', 'email' => '', 'daten' => []];
    if (!isset(CLEANOS_FELDER[$art])) {
        $ergebnis['fehler'][] = 'art';
        return $ergebnis;
    }
    // Für Menschen unsichtbares Feld: Wer es ausfüllt, ist ein Programm.
    if (cleanos_text($post['website'] ?? '', 200) !== '') {
        $ergebnis['spam'] = true;
    }
    foreach (CLEANOS_FELDER[$art] as $feld => [$beschriftung, $max, $pflicht]) {
        $wert = cleanos_text($post[$feld] ?? '', $max, $feld === 'nachricht');
        if ($pflicht && $wert === '') {
            $ergebnis['fehler'][] = $feld;
        }
        if ($wert !== '') {
            $ergebnis['daten'][$beschriftung] = $wert;
        }
        if ($feld === 'name') {
            $ergebnis['name'] = $wert;
        }
        if ($feld === 'email' && $wert !== '') {
            if (filter_var($wert, FILTER_VALIDATE_EMAIL) === false) {
                $ergebnis['fehler'][] = 'email';
            } else {
                $ergebnis['email'] = $wert;
            }
        }
        if ($feld === 'telefon' && $wert !== '' && !preg_match('/^[0-9 +()\/.-]{5,40}$/', $wert)) {
            $ergebnis['fehler'][] = 'telefon';
        }
    }
    foreach (CLEANOS_LISTEN[$art] as $feld => $beschriftung) {
        $werte = $post[$feld] ?? [];
        $werte = is_array($werte) ? array_slice($werte, 0, 20) : [$werte];
        $werte = array_values(array_filter(array_map(static fn ($w) => cleanos_text($w, 80), $werte), 'strlen'));
        if ($werte) {
            $ergebnis['daten'][$beschriftung] = implode(', ', $werte);
        }
    }
    // Von welcher Seite die Anfrage kam: nur ein Pfad der eigenen Website, sonst weglassen
    $seite = cleanos_text($post['seite'] ?? '', 120);
    if (preg_match('~^/[a-z0-9/._-]*$~', $seite)) {
        $ergebnis['daten']['Gesendet von der Seite'] = $seite;
    }
    // Ohne Rückrufnummer und ohne E-Mail können wir nicht antworten.
    if ($art === 'angebot' && $ergebnis['email'] === '' && !isset($ergebnis['daten']['Telefon'])) {
        $ergebnis['fehler'][] = 'kontakt';
    }
    $nachricht = $ergebnis['daten']['Nachricht'] ?? '';
    if (preg_match_all('~(https?://|www\.)~i', $nachricht) > 3) {
        $ergebnis['spam'] = true;
    }
    $ergebnis['fehler'] = array_values(array_unique($ergebnis['fehler']));
    return $ergebnis;
}

/** Kopfzeilen-Wert in UTF-8 (Betreff, Name): ohne Zeilenumbruch, kodiert. */
function cleanos_kopf(string $text): string
{
    $text = trim(preg_replace('/[\r\n\t]+/', ' ', $text) ?? '');
    if (preg_match('/^[\x20-\x7e]*$/', $text)) {
        return $text;
    }
    return '=?UTF-8?B?' . base64_encode($text) . '?=';
}

/** Baut die E-Mail: an, betreff, text, kopf (Kopfzeilen als Text), absender. */
function cleanos_mail(array $p, array $cfg, string $host, string $zeit): array
{
    $bewerbung = $p['art'] === 'bewerbung';
    $an = implode(', ', $bewerbung ? $cfg['bewerbung'] : $cfg['angebot']);
    $betreff = ($bewerbung ? 'Bewerbung' : 'Anfrage') . ' über die Website: ' . $p['name'];
    $zeilen = [];
    $nachricht = null;
    foreach ($p['daten'] as $beschriftung => $wert) {
        if ($beschriftung === 'Nachricht') {
            $nachricht = $wert;
            continue;
        }
        // nach Buchstaben auffüllen, nicht nach Bytes (str_pad zählt „ä“ doppelt, dann verrutscht die Spalte)
        $titel = $beschriftung . ':';
        $zeilen[] = $titel . str_repeat(' ', max(1, 26 - preg_match_all('/./us', $titel))) . $wert;
    }
    $text = ($bewerbung ? 'Neue Bewerbung' : 'Neue Anfrage') . " über das Formular auf {$host}\n\n" . implode("\n", $zeilen);
    if ($nachricht !== null) {
        $text .= "\n\nNachricht:\n" . $nachricht;
    }
    $text .= "\n\n-- \nGesendet am {$zeit}." . ($p['email'] !== '' ? ' „Antworten“ schreibt direkt an die anfragende Person.' : ' Keine E-Mail-Adresse angegeben: bitte telefonisch melden.');
    $kopf = [
        'From: ' . cleanos_kopf($cfg['absenderName']) . ' <' . $cfg['absender'] . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    if ($p['email'] !== '') {
        // filter_var hat geprüft: keine Zeilenumbrüche, keine Kopfzeilen-Tricks
        $kopf[] = 'Reply-To: ' . cleanos_kopf($p['name']) . ' <' . $p['email'] . '>';
    }
    return ['an' => $an, 'betreff' => cleanos_kopf($betreff), 'text' => $text, 'kopf' => implode("\r\n", $kopf), 'absender' => $cfg['absender']];
}

/** Höchstens $max Anfragen je Stunde je Adresse. Gespeichert wird nur ein Hash der IP-Adresse, nach einem Tag gelöscht. */
function cleanos_darf(string $ordner, string $ip, int $max, int $jetzt): bool
{
    if (!is_dir($ordner) && !@mkdir($ordner, 0700, true)) {
        return true; // ohne beschreibbaren Ordner lieber annehmen als Anfragen verlieren
    }
    $datei = $ordner . '/' . hash('sha256', $ip . '|' . gmdate('Y-m-d', $jetzt) . '|cleanos') . '.json';
    $f = @fopen($datei, 'c+');
    if (!$f) {
        return true;
    }
    flock($f, LOCK_EX);
    $zeiten = json_decode((string) stream_get_contents($f), true);
    $zeiten = array_values(array_filter(is_array($zeiten) ? $zeiten : [], static fn ($t) => is_int($t) && $t > $jetzt - 3600));
    $erlaubt = count($zeiten) < $max;
    if ($erlaubt) {
        $zeiten[] = $jetzt;
    }
    ftruncate($f, 0);
    rewind($f);
    fwrite($f, json_encode($zeiten));
    flock($f, LOCK_UN);
    fclose($f);
    if (random_int(1, 50) === 1) {
        foreach (glob($ordner . '/*.json') ?: [] as $alt) {
            if (filemtime($alt) < $jetzt - 86400) {
                @unlink($alt);
            }
        }
    }
    return $erlaubt;
}

function cleanos_weiter(string $ziel, int $status = 303): void
{
    header('Cache-Control: no-store');
    header('Location: ' . $ziel, true, $status);
    exit;
}

if (!defined('CLEANOS_TEST')) {
    $cfg = require __DIR__ . '/privat/einstellungen.php';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        cleanos_weiter('/kontakt/');
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $herkunft = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($herkunft !== '' && $herkunft !== 'null' && parse_url($herkunft, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) {
        cleanos_weiter($cfg['fehler']);
    }
    $p = cleanos_pruefen($_POST);
    $danke = $cfg['danke'][$p['art']] ?? $cfg['danke']['angebot'];
    if ($p['spam']) {
        cleanos_weiter($danke); // Bots erfahren nicht, dass sie erkannt wurden
    }
    if ($p['fehler']) {
        cleanos_weiter($cfg['fehler']);
    }
    if (!cleanos_darf(__DIR__ . '/privat/zaehler', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (int) $cfg['proStundeJeAdresse'], time())) {
        cleanos_weiter($cfg['fehler']);
    }
    $zeit = (new DateTimeImmutable('now', new DateTimeZone('Europe/Vienna')))->format('d.m.Y \u\m H:i \U\h\r');
    $m = cleanos_mail($p, $cfg, $host, $zeit);
    if (!mail($m['an'], $m['betreff'], $m['text'], $m['kopf'], '-f' . $m['absender'])) {
        error_log('Website-Formular: mail() ist fehlgeschlagen (' . $p['art'] . ')');
        cleanos_weiter($cfg['fehler']);
    }
    cleanos_weiter($danke);
}
