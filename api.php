<?php
// Eigene Schnittstelle der App für andere Programme (Homepage-Formular, Zeiterfassung, Buchhaltung, Make, Zapier …).
// Anmeldung mit einem eigenen Schlüssel im Kopf „X-Api-Key“ (oder „Authorization: Bearer …“). Schlüssel und ihre Rechte
// legt das Büro in der App an (Einstellungen → Schnittstellen, dienste.php); gespeichert ist nur der Hashwert.
//
// Lesen (aus der Kopie, die die App überträgt, privat/api/stand.json):
//   GET  api.php/v1                       Name und Rechte des Schlüssels, Zeit der Kopie
//   GET  api.php/v1/objekte               { at, anzahl, objekte: [{ id, name, adresse, lat, lon, leistungen, ansprechperson … }] }
//   GET  api.php/v1/mitarbeitende         { at, anzahl, mitarbeitende: [{ id, personalnummer, name, wochenstunden }] }
//   GET  api.php/v1/dienstplan?von&bis    { at, anzahl, dienstplan: [{ id, datum, beginn, ende, objektId, objekt, leistung, personen }] }
//   GET  api.php/v1/aufgaben              { at, anzahl, aufgaben: [{ id, titel, status, faellig, zustaendig, objektId }] }
// Schreiben (wartet in privat/api/eingang/, bis das Büro es in der App übernimmt; nichts ändert sich von selbst):
//   POST api.php/v1/anfragen              { name*, kontakt, telefon, email, strasse, plz, ort, text, fremdId }
//   POST api.php/v1/objekte               { name*, adresse, kontakt, telefon, email, anweisungen, fremdId }
//   POST api.php/v1/aufgaben              { titel*, notiz, faellig (JJJJ-MM-TT), dringend, objektId, fremdId }
//   GET  api.php/v1/eingang/<id>          { id, stand: wartet|uebernommen|verworfen }
// fremdId: Kennung im anderen Programm. Derselbe Eintrag noch einmal geschickt ergibt keinen zweiten.
// JSON oder Formularfelder. Ohne PATH_INFO am Server: api.php?pfad=anfragen. Fehler: { fehler: Text }.
// Für Tests: DIENSTE_ORDNER.

declare(strict_types=1);

require __DIR__ . '/wetter-lib.php';
require __DIR__ . '/webspace-lib.php';

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
}

const MAX_LESEN_TAG = 5000;
const MAX_SCHREIBEN_TAG = 300;
const MAX_FALSCH = 20;          // falsche Schlüssel je Adresse und Stunde
const MAX_INHALT = 32768;

header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

function ordner(): string
{
    return getenv('DIENSTE_ORDNER') ?: __DIR__ . '/privat';
}

function aus(int $status, array $daten): void
{
    http_response_code($status);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Ein Textfeld: ohne Steuerzeichen, gekürzt. Zeilenumbrüche nur bei langen Texten. */
function feld(array $d, string $name, int $max, bool $mehrzeilig = false): string
{
    $v = $d[$name] ?? '';
    if (!is_string($v) && !is_int($v) && !is_float($v)) {
        return '';
    }
    $v = str_replace(["\r\n", "\r"], "\n", (string) $v);
    if (!mb_check_encoding($v, 'UTF-8')) {
        $v = mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1');
    }
    $v = (string) preg_replace($mehrzeilig ? '/[^\P{C}\n\t]/u' : '/\p{C}+/u', $mehrzeilig ? '' : ' ', $v);
    return mb_substr(trim($v), 0, $max);
}

// ---------------------------------------------------------------- Schlüssel prüfen

$zaehler = ordner() . '/api-nutzung.json';
$wien = new DateTimeZone('Europe/Vienna');
$heute = (new DateTimeImmutable('now', $wien))->format('Y-m-d');
$adresse = substr(hash('sha256', adresse_fuer_grenzen((string) ($_SERVER['REMOTE_ADDR'] ?? ''))), 0, 16);

$gegeben = trim((string) ($_SERVER['HTTP_X_API_KEY'] ?? ''));
if ($gegeben === '') {
    $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    $gegeben = preg_match('/^Bearer\s+(\S+)$/i', $auth, $m) ? $m[1] : '';
}
if ($gegeben === '') {
    aus(401, ['fehler' => 'Schlüssel fehlt: im Kopf „X-Api-Key“ mitschicken. Schlüssel legt das Büro in der App an (Einstellungen → Schnittstellen).']);
}
$nutzung = json_decode((string) @file_get_contents($zaehler), true);
$falsch = $nutzung['falsch'][$adresse] ?? null;
if (is_array($falsch) && (int) ($falsch['bis'] ?? 0) > time() && (int) ($falsch['n'] ?? 0) >= MAX_FALSCH) {
    aus(429, ['fehler' => 'Zu viele falsche Schlüssel von dieser Adresse. Bitte in einer Stunde noch einmal.']);
}
$hash = hash('sha256', $gegeben);
$schluessel = null;
foreach (api_schluessel(ordner()) as $s) {
    if (hash_equals((string) $s['hash'], $hash) && !empty($s['aktiv'])) {
        $schluessel = $s;
    }
}
if (!$schluessel) {
    api_sperre($zaehler, function (array &$n) use ($adresse) {
        $alt = array_filter((array) ($n['falsch'] ?? []), fn ($f) => is_array($f) && (int) ($f['bis'] ?? 0) > time());
        $alt[$adresse] = ['n' => (int) ($alt[$adresse]['n'] ?? 0) + 1, 'bis' => (int) ($alt[$adresse]['bis'] ?? time() + 3600)];
        $n['falsch'] = array_slice($alt, -500, null, true);
        return true;
    });
    aus(401, ['fehler' => 'Schlüssel unbekannt oder ausgeschaltet.']);
}

// ---------------------------------------------------------------- Weg und Recht

$pfad = (string) ($_SERVER['PATH_INFO'] ?? '');
$pfad = trim($pfad !== '' ? $pfad : (string) ($_GET['pfad'] ?? ''), '/');
$pfad = trim((string) preg_replace('#^v1(/|$)#', '', $pfad), '/');
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($methode, ['GET', 'POST'], true)) {
    aus(405, ['fehler' => 'Nur GET und POST.']);
}
$schreiben = $methode === 'POST';
$rechte = (array) ($schluessel['rechte'] ?? []);
$art = $pfad;
$eingangId = '';
if (!$schreiben && preg_match('#^eingang/([a-f0-9]{24})$#', $pfad, $m)) {
    $eingangId = $m[1];
} elseif ($pfad !== '' || $schreiben) {
    if (!in_array($art, $schreiben ? API_SCHREIBEN : API_LESEN, true)) {
        aus(404, ['fehler' => 'Diesen Bereich gibt es nicht. ' . ($schreiben ? 'Schreiben: ' . implode(', ', API_SCHREIBEN) : 'Lesen: ' . implode(', ', API_LESEN)) . '.']);
    }
    if (!in_array(($schreiben ? 'schreiben.' : 'lesen.') . $art, $rechte, true)) {
        aus(403, ['fehler' => 'Dieser Schlüssel darf „' . $art . '“ nicht ' . ($schreiben ? 'schreiben' : 'lesen') . '.']);
    }
}

$frei = api_sperre($zaehler, function (array &$n) use ($heute, $schluessel, $schreiben) {
    if (($n['tag'] ?? '') !== $heute) {
        $n['tag'] = $heute;
        $n['anfragen'] = [];
    }
    $k = $schluessel['id'] . ($schreiben ? ':s' : ':l');
    $n['anfragen'][$k] = (int) ($n['anfragen'][$k] ?? 0) + 1;
    $n['zuletzt'][$schluessel['id']] = date('c');
    return $n['anfragen'][$k] <= ($schreiben ? MAX_SCHREIBEN_TAG : MAX_LESEN_TAG);
});
if ($frei === null) {
    aus(500, ['fehler' => 'Ordner privat/ ist am Webspace nicht beschreibbar.']);
}
if (!$frei) {
    aus(429, ['fehler' => 'Tagesgrenze für diesen Schlüssel erreicht (' . ($schreiben ? MAX_SCHREIBEN_TAG : MAX_LESEN_TAG) . ').']);
}

// ---------------------------------------------------------------- Lesen

if (!$schreiben) {
    if ($eingangId !== '') {
        $d = json_decode((string) @file_get_contents(ordner() . '/api/eingang/' . $eingangId . '.json'), true);
        $erledigt = json_decode((string) @file_get_contents(ordner() . '/api/erledigt.json'), true);
        // nur eigene Einträge: fremde sehen aus wie unbekannte
        if (is_array($d) && ($d['schluesselId'] ?? '') === $schluessel['id']) {
            aus(200, ['id' => $eingangId, 'stand' => 'wartet']);
        }
        if (!is_array($d) && isset($erledigt[$eingangId]['stand'])) {
            aus(200, ['id' => $eingangId, 'stand' => (string) $erledigt[$eingangId]['stand']]);
        }
        aus(404, ['fehler' => 'Eintrag unbekannt.']);
    }
    $stand = json_decode((string) @file_get_contents(ordner() . '/api/stand.json'), true);
    $stand = is_array($stand) ? $stand : [];
    if ($pfad === '') {
        aus(200, ['name' => (string) ($schluessel['name'] ?? ''), 'rechte' => array_values($rechte), 'at' => $stand['at'] ?? null]);
    }
    if (!is_array($stand['daten'][$art] ?? null)) {
        aus(503, ['fehler' => 'Noch keine Daten übertragen. Die App überträgt sie, sobald jemand mit Vollzugriff sie offen hat.']);
    }
    $liste = $stand['daten'][$art];
    if ($art === 'dienstplan') {
        foreach (['von' => 1, 'bis' => -1] as $name => $richtung) {
            $grenze = (string) ($_GET[$name] ?? '');
            if ($grenze === '') {
                continue;
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $grenze)) {
                aus(400, ['fehler' => '„' . $name . '“ bitte als JJJJ-MM-TT.']);
            }
            $liste = array_values(array_filter($liste, fn ($e) => strcmp((string) ($e['datum'] ?? ''), $grenze) * $richtung >= 0));
        }
    }
    aus(200, ['at' => $stand['at'] ?? null, 'anzahl' => count($liste), $art => $liste]);
}

// ---------------------------------------------------------------- Schreiben

$roh = (string) file_get_contents('php://input', false, null, 0, MAX_INHALT + 1);
if (strlen($roh) > MAX_INHALT) {
    aus(413, ['fehler' => 'Zu groß (höchstens 32 KB).']);
}
$d = $_POST ?: json_decode($roh, true);
if (!is_array($d)) {
    aus(400, ['fehler' => 'JSON oder Formularfelder erwartet.']);
}
if ($art === 'aufgaben') {
    $daten = ['titel' => feld($d, 'titel', 200), 'notiz' => feld($d, 'notiz', 2000, true), 'faellig' => feld($d, 'faellig', 10), 'dringend' => in_array($d['dringend'] ?? false, [true, 1, '1', 'true', 'ja'], true), 'objektId' => feld($d, 'objektId', 60)];
    $pflicht = 'titel';
    if ($daten['faellig'] !== '' && !(preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $daten['faellig'], $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]))) {
        aus(400, ['fehler' => '„faellig“ bitte als JJJJ-MM-TT.']);
    }
} else {
    $daten = ['name' => feld($d, 'name', 120), 'kontakt' => feld($d, 'kontakt', 120), 'telefon' => feld($d, 'telefon', 40), 'email' => feld($d, 'email', 120)];
    $daten += $art === 'objekte'
        ? ['adresse' => feld($d, 'adresse', 200), 'anweisungen' => feld($d, 'anweisungen', 2000, true)]
        : ['strasse' => feld($d, 'strasse', 120), 'plz' => feld($d, 'plz', 10), 'ort' => feld($d, 'ort', 80), 'text' => feld($d, 'text', 4000, true)];
    $pflicht = 'name';
    if ($daten['email'] !== '' && !filter_var($daten['email'], FILTER_VALIDATE_EMAIL)) {
        aus(400, ['fehler' => 'Die E-Mail-Adresse ist ungültig.']);
    }
}
if ($daten[$pflicht] === '') {
    aus(400, ['fehler' => 'Das Feld „' . $pflicht . '“ fehlt.']);
}
$fremd = feld($d, 'fremdId', 120);
$id = $fremd !== '' ? substr(hash('sha256', $schluessel['id'] . '|' . $art . '|' . $fremd), 0, 24) : bin2hex(random_bytes(12));
$datei = ordner() . '/api/eingang/' . $id . '.json';
$erledigt = json_decode((string) @file_get_contents(ordner() . '/api/erledigt.json'), true);
if (isset($erledigt[$id]['stand'])) {
    aus(200, ['id' => $id, 'stand' => (string) $erledigt[$id]['stand'], 'schonDa' => true]);
}
if (is_file($datei)) {
    aus(200, ['id' => $id, 'stand' => 'wartet', 'schonDa' => true]);
}
if (count(glob(ordner() . '/api/eingang/*.json') ?: []) >= API_MAX_EINGANG) {
    aus(429, ['fehler' => 'Zu viele wartende Einträge. Bitte zuerst in der App übernehmen.']);
}
if (!is_dir(dirname($datei)) && !@mkdir(dirname($datei), 0775, true) && !is_dir(dirname($datei))) {
    aus(500, ['fehler' => 'Ordner privat/ ist am Webspace nicht beschreibbar.']);
}
$eintrag = ['id' => $id, 'art' => $art, 'at' => date('c'), 'von' => (string) ($schluessel['name'] ?? ''), 'schluesselId' => $schluessel['id'], 'fremdId' => $fremd, 'daten' => $daten];
$tmp = $datei . '.' . bin2hex(random_bytes(4)) . '.tmp';
if (@file_put_contents($tmp, json_encode($eintrag, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false || !@rename($tmp, $datei)) {
    aus(500, ['fehler' => 'Ordner privat/ ist am Webspace nicht beschreibbar.']);
}
aus(201, ['id' => $id, 'stand' => 'wartet']);
