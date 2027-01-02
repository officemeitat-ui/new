<?php
// Dienste am Webspace für die App (Muster ki.php und routing.php): zentrales Fehlerprotokoll aller Geräte und Webhooks
// (Ereignisse aus den Automatisierungen an Power Automate, Make, Zapier o. Ä.). Adressen der Webhooks und das gemeinsame
// Geheimnis für die Signatur liegen nur hier am Webspace (privat/webhooks.json), nie im Browser und nie in SharePoint.
//
// Die App schickt das Microsoft-Token der angemeldeten Person im Kopf X-Microsoft-Token mit. dienste.php prüft wie
// ki.php: eigener Tenant, eigene App, echt (Microsoft Graph /me), keine Gastkonten (außer config.json →
// sharepoint.allowGuests), Rolle in der App (config.json → access); Einrichten und Lesen nur mit Vollzugriff
// (access.planners).
//
// Aktionen:
//   dienste.php?aktion=fehler              (POST) { eintraege: [{ at, meldung, quelle, ansicht, version, geraet }] }
//                                                höchstens 20 je Anfrage und 200 je Person und Tag; gespeichert je Monat
//                                                in privat/fehler/<JJJJ-MM>.json, nach 6 Monaten gelöscht
//   dienste.php?aktion=fehler-liste        (GET)  letzte Einträge der zwei letzten Monate – nur Vollzugriff
//   dienste.php?aktion=fehler-leeren       (POST) alle Einträge löschen – nur Vollzugriff
//   dienste.php?aktion=webhooks            (GET)  Ziele (Adresse gekürzt), Ende des Geheimnisses, letzte Sendungen – nur Vollzugriff
//   dienste.php?aktion=webhooks-einrichten (POST) { ziele: [{ id?, name, url?, ereignisse: [], aktiv }], neuesGeheimnis? }
//                                                – nur Vollzugriff; Adresse nur https, keine internen Adressen; ohne url
//                                                bleibt die gespeicherte; das Geheimnis kommt nur beim Anlegen ganz zurück
//   dienste.php?aktion=webhook-senden      (POST) { ereignis, daten } an alle aktiven Ziele mit diesem Ereignis (leere
//                                                Liste = alle); höchstens 300 Sendungen am Tag; Kopf X-Cleanos-Signatur:
//                                                sha256=<HMAC-SHA256 des Inhalts mit dem Geheimnis>, X-Cleanos-Ereignis
//   dienste.php?aktion=webhook-test        (POST) { id } Testereignis an ein Ziel – nur Vollzugriff
//   dienste.php?aktion=push                (POST) { an: [Push-Thema …], klick? } Push „Du wurdest im Chat erwähnt“ (ntfy,
//                                                ohne Inhalt und ohne Namen) an höchstens 10 Themen; 200 am Tag; Server
//                                                wie „Plan am Handy“ (privat/mitarbeiter.json → ntfy), sonst ntfy.sh
// Einstellungen → Schnittstellen (alle nur Vollzugriff; Schlüssel kommen nie zurück, höchstens ihre letzten vier Zeichen):
//   dienste.php?aktion=verbindungen        (GET)  Stand aller Anbindungen: KI, Google, OpenRouteService, SMS, WhatsApp, Webhooks,
//                                                eigene Schnittstelle (api.php) mit Schlüsseln und Zahl der wartenden Einträge
//   dienste.php?aktion=sms-einrichten      (POST) { anbieter?, schluessel?, absender?, benutzer?, passwort?, server?, entfernen? }
//   dienste.php?aktion=sms-test            (POST) { an } Probe-SMS, höchstens 10 am Tag
//   dienste.php?aktion=api-schluessel      (POST) { neu: { name, rechte } } → der Schlüssel kommt einmal ganz zurück, oder
//                                                { aendern: { id, aktiv } } oder { loeschen: id }; höchstens 20 Schlüssel
//   dienste.php?aktion=api-eingang         (GET)  wartende Einträge, welche Bereiche gelesen werden dürfen, Stand der Kopie
//   dienste.php?aktion=api-erledigt        (POST) { ids: [{ id, stand: uebernommen|verworfen }] } Einträge am Webspace löschen
//   dienste.php?aktion=api-stand           (POST) { kennung, daten: { objekte, mitarbeitende, dienstplan, aufgaben } } Kopie zum
//                                                Lesen; gespeichert werden nur Bereiche, die ein aktiver Schlüssel lesen darf
// Für Tests: DIENSTE_ORDNER, DIENSTE_CONFIG, DIENSTE_GRAPH_URL, DIENSTE_GRAPH_GRUPPEN_URL, DIENSTE_LOKAL=1 (erlaubt
// http und 127.0.0.1 als Ziel einer Attrappe).

declare(strict_types=1);

require __DIR__ . '/wetter-lib.php';
require __DIR__ . '/webspace-lib.php';

// Fehler nie in die Antwort (Serverpfade, Stacktraces), nur ins Fehlerprotokoll des Webspace
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
}

const MAX_JE_ANFRAGE = 20;
const MAX_JE_TAG = 200;
const MAX_JE_MONAT = 3000;
const MONATE_BEHALTEN = 6;
const MAX_TEXT = 500;
const MAX_ZIELE = 10;
const MAX_SENDUNGEN_TAG = 300;
const MAX_DATEN = 16384;
const EREIGNIS_MUSTER = '/^[a-z0-9_.-]{1,60}$/';
const THEMA_MUSTER = '/^[A-Za-z0-9_-]{6,64}$/';
const MAX_PUSH_TAG = 200;
const MAX_SMS_PROBEN_TAG = 10;
const MAX_API_SCHLUESSEL = 20;
const MAX_API_STAND = 4194304;

header('Cache-Control: no-store');

function ordner(): string
{
    return getenv('DIENSTE_ORDNER') ?: __DIR__ . '/privat';
}

function json_lesen(string $datei): array
{
    $d = is_file($datei) ? json_decode((string) @file_get_contents($datei), true) : null;
    return is_array($d) ? $d : [];
}

function json_schreiben(string $datei, array $daten): bool
{
    if (!is_dir(dirname($datei)) && !@mkdir(dirname($datei), 0775, true)) {
        return false;
    }
    $tmp = $datei . '.' . bin2hex(random_bytes(4)) . '.tmp';
    return @file_put_contents($tmp, json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) !== false && @rename($tmp, $datei);
}

/** Fehler wie bei ki.php: { type: 'error', error: { type, message } }. */
function fehler(int $status, string $typ, string $text): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['type' => 'error', 'error' => ['type' => $typ, 'message' => $text]], JSON_UNESCAPED_UNICODE);
    exit;
}

function antwort(array $daten): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function app_config(): array
{
    return json_lesen(getenv('DIENSTE_CONFIG') ?: __DIR__ . '/config.json');
}

function b64url(string $s): string
{
    return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4));
}

function heute(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Europe/Vienna')))->format('Y-m-d');
}

function inhalt(int $max = 65536): array
{
    $roh = (string) file_get_contents('php://input', false, null, 0, $max + 1);
    if (strlen($roh) > $max) {
        fehler(413, 'request_too_large', 'Anfrage zu groß.');
    }
    $d = json_decode($roh, true);
    if (!is_array($d)) {
        fehler(400, 'invalid_request_error', 'JSON erwartet.');
    }
    return $d;
}

/** Zähler mit Sperre lesen und ändern (privat/dienste-nutzung.json). */
function nutzung(callable $fn)
{
    $datei = ordner() . '/dienste-nutzung.json';
    if (!is_dir(ordner())) {
        @mkdir(ordner(), 0775, true);
    }
    $h = @fopen($datei, 'c+');
    if (!$h) {
        return $fn([]);
    }
    flock($h, LOCK_EX);
    $d = json_decode((string) stream_get_contents($h), true);
    $d = is_array($d) ? $d : [];
    if (($d['tag'] ?? '') !== heute()) {
        $d = ['tag' => heute(), 'fehler' => [], 'sendungen' => 0];
    }
    $res = $fn($d);
    ftruncate($h, 0);
    rewind($h);
    fwrite($h, json_encode($d, JSON_UNESCAPED_UNICODE));
    flock($h, LOCK_UN);
    fclose($h);
    return $res;
}

/**
 * Microsoft-Token prüfen (wie ki.php): eigener Tenant, eigene App, nicht abgelaufen, von Microsoft Graph angenommen.
 * Liefert ['upn' => …, 'name' => …, 'rolle' => true|false|null].
 */
function person(array $cfg): array
{
    $t = (string) ($_SERVER['HTTP_X_MICROSOFT_TOKEN'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]+\.([A-Za-z0-9_-]+)\.[A-Za-z0-9_-]*$/', $t, $m)) {
        fehler(401, 'authentication_error', 'Nicht angemeldet: Bitte die App neu laden und mit Microsoft anmelden.');
    }
    $p = json_decode(b64url($m[1]), true);
    if (!is_array($p)) {
        fehler(401, 'authentication_error', 'Anmeldung ungültig.');
    }
    if ((int) ($p['exp'] ?? 0) < time()) {
        fehler(401, 'authentication_error', 'Anmeldung abgelaufen: Bitte die App neu laden.');
    }
    $tenant = strtolower((string) ($cfg['sharepoint']['tenantId'] ?? ''));
    $client = strtolower((string) ($cfg['sharepoint']['clientId'] ?? ''));
    if ($tenant === '' || strtolower((string) ($p['tid'] ?? '')) !== $tenant) {
        fehler(403, 'permission_error', 'Nur für Konten der eigenen Firma.');
    }
    if ($client !== '' && strtolower((string) ($p['appid'] ?? $p['azp'] ?? '')) !== $client) {
        fehler(403, 'permission_error', 'Token gehört nicht zu dieser App.');
    }
    // Echtheit: Graph nimmt das Token an (gefälschte Tokens fallen hier durch)
    $cache = ordner() . '/dienste-cache/' . hash('sha256', $t) . '.json';
    $c = json_lesen($cache);
    if (($c['bis'] ?? 0) > time() && !empty($c['upn']) && is_bool($c['rolle'] ?? null)) {
        return $c;
    }
    $ch = curl_init(getenv('DIENSTE_GRAPH_URL') ?: 'https://graph.microsoft.com/v1.0/me?$select=userPrincipalName,mail,displayName,userType');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $t]]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $me = is_string($raw) ? json_decode($raw, true) : null;
    if ($code !== 200 || !is_array($me)) {
        fehler(401, 'authentication_error', 'Microsoft hat die Anmeldung nicht bestätigt: Bitte neu anmelden.');
    }
    $person = ['upn' => strtolower((string) ($me['userPrincipalName'] ?? $me['mail'] ?? '')), 'name' => (string) ($me['displayName'] ?? ''), 'bis' => min((int) $p['exp'], time() + 600)];
    // Gastkonten (B2B) bekommen im eigenen Tenant ein echtes Token dieser App; die App weist sie ab (config.json →
    // sharepoint.allowGuests), dienste.php ebenso (laut Graph, nicht laut ungeprüftem Token)
    if (empty($cfg['sharepoint']['allowGuests']) && (($me['userType'] ?? '') === 'Guest' || str_contains($person['upn'], '#ext#'))) {
        fehler(403, 'permission_error', 'Gastkonten sind gesperrt: Bitte mit dem eigenen Firmenkonto anmelden.');
    }
    $person['rolle'] = hat_rolle($cfg, $person['upn'], $t, getenv('DIENSTE_GRAPH_GRUPPEN_URL') ?: 'https://graph.microsoft.com/v1.0/me/transitiveMemberOf?$select=id&$top=999');
    foreach (glob(ordner() . '/dienste-cache/*.json') ?: [] as $f) {
        if (filemtime($f) < time() - 3600) {
            @unlink($f);
        }
    }
    if ($person['rolle'] !== null) {
        json_schreiben($cache, $person);
    }
    return $person;
}

/** Rolle in der App wie in ki.php: E-Mail in access.planners bzw. access.members oder Mitglied einer Gruppe aus access.groups. */
function hat_rolle(array $cfg, string $upn, string $token, string $gruppenUrl): ?bool
{
    $a = is_array($cfg['access'] ?? null) ? $cfg['access'] : [];
    $mails = [];
    $listen = [(array) ($a['planners'] ?? [])];
    foreach ((array) ($a['members'] ?? []) as $liste) {
        $listen[] = (array) $liste;
    }
    foreach ($listen as $liste) {
        foreach ($liste as $e) {
            $e = strtolower(trim((string) $e));
            if ($e !== '') {
                $mails[$e] = true;
            }
        }
    }
    $gruppen = [];
    foreach ((array) ($a['groups'] ?? []) as $liste) {
        foreach ((array) $liste as $g) {
            $g = strtolower(trim((string) $g));
            if ($g !== '') {
                $gruppen[$g] = true;
            }
        }
    }
    if (!$mails && !$gruppen) {
        return true;
    }
    if ($upn !== '' && isset($mails[strtolower($upn)])) {
        return true;
    }
    if (!$gruppen) {
        return false;
    }
    $port = parse_url($gruppenUrl, PHP_URL_PORT);
    $host = (string) parse_url($gruppenUrl, PHP_URL_SCHEME) . '://' . (string) parse_url($gruppenUrl, PHP_URL_HOST) . ($port ? ':' . $port : '') . '/';
    $url = $gruppenUrl;
    for ($seite = 0; $url !== '' && $seite < 20; $seite++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $d = is_string($raw) ? json_decode($raw, true) : null;
        if ($code !== 200 || !is_array($d)) {
            return null;
        }
        foreach ((array) ($d['value'] ?? []) as $o) {
            if (is_array($o) && isset($gruppen[strtolower((string) ($o['id'] ?? ''))])) {
                return true;
            }
        }
        $naechste = $d['@odata.nextLink'] ?? '';
        $url = is_string($naechste) && str_starts_with($naechste, $host) ? $naechste : '';
    }
    return false;
}

function ist_vollzugriff(array $cfg, string $upn): bool
{
    $planner = array_map('strtolower', array_map('strval', (array) ($cfg['access']['planners'] ?? [])));
    return $upn !== '' && in_array(strtolower($upn), $planner, true);
}

/** Kurzer Text ohne Steuerzeichen; E-Mail-Adressen und lange Ziffernfolgen (IBAN, SV-Nummer) unkenntlich. */
function text_kurz($v, int $max = MAX_TEXT): string
{
    $s = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', ' ', (string) (is_scalar($v) ? $v : ''));
    $s = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[E-Mail]', (string) $s);
    $s = preg_replace('/\d[\d ]{9,}\d/', '[Ziffern]', (string) $s);
    return mb_substr(trim((string) $s), 0, $max);
}

// ---------------------------------------------------------------- Fehlerprotokoll

function fehler_datei(string $monat): string
{
    return ordner() . '/fehler/' . $monat . '.json';
}

function fehler_aufraeumen(): void
{
    $grenze = (new DateTimeImmutable('first day of this month', new DateTimeZone('Europe/Vienna')))->modify('-' . MONATE_BEHALTEN . ' months')->format('Y-m');
    foreach (glob(ordner() . '/fehler/*.json') ?: [] as $f) {
        if (basename($f, '.json') < $grenze) {
            @unlink($f);
        }
    }
}

// ---------------------------------------------------------------- Webhooks

function webhooks(): array
{
    $d = json_lesen(ordner() . '/webhooks.json');
    return ['ziele' => is_array($d['ziele'] ?? null) ? array_values($d['ziele']) : [], 'geheimnis' => (string) ($d['geheimnis'] ?? ''), 'log' => is_array($d['log'] ?? null) ? $d['log'] : []];
}

/** Adresse für die Anzeige: https://host/… (Pfad und Abfrage enthalten oft ein Zugangszeichen). */
function url_kurz(string $u): string
{
    $h = (string) parse_url($u, PHP_URL_HOST);
    return $h !== '' ? (string) parse_url($u, PHP_URL_SCHEME) . '://' . $h . '/…' : '';
}

/** Ziel erlaubt? Nur https, kein Benutzer im Link, keine internen Adressen (auch nicht über DNS). '' = in Ordnung. */
function url_problem(string $u): string
{
    $lokal = getenv('DIENSTE_LOKAL') === '1';
    if (strlen($u) > 1000 || !filter_var($u, FILTER_VALIDATE_URL)) {
        return 'Die Adresse ist ungültig.';
    }
    $teile = parse_url($u);
    if (($teile['scheme'] ?? '') !== 'https' && !($lokal && ($teile['scheme'] ?? '') === 'http')) {
        return 'Nur Adressen mit https:// sind erlaubt.';
    }
    if (isset($teile['user']) || isset($teile['pass'])) {
        return 'Bitte keinen Benutzer oder kein Passwort im Link.';
    }
    $host = (string) ($teile['host'] ?? '');
    if ($lokal) {
        return '';
    }
    $ips = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) ? [trim($host, '[]')] : (gethostbynamel($host) ?: []);
    if (!$ips) {
        return 'Der Server der Adresse ist nicht auffindbar.';
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return 'Interne Adressen sind nicht erlaubt.';
        }
    }
    return '';
}

/** Ein Ereignis an ein Ziel senden. Liefert ['ok' => bool, 'status' => int, 'fehler' => string]. */
function senden(array $ziel, string $geheimnis, string $ereignis, array $daten, array $person): array
{
    if (($p = url_problem((string) ($ziel['url'] ?? ''))) !== '') {
        return ['ok' => false, 'status' => 0, 'fehler' => $p];
    }
    $body = json_encode(['ereignis' => $ereignis, 'zeit' => date('c'), 'id' => bin2hex(random_bytes(8)), 'von' => $person['name'] ?: $person['upn'], 'daten' => $daten], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ch = curl_init((string) $ziel['url']);
    // die eben geprüfte Adresse festhalten: keine zweite Namensauflösung auf eine interne Adresse (DNS-Rebinding)
    $host = (string) parse_url((string) $ziel['url'], PHP_URL_HOST);
    if (getenv('DIENSTE_LOKAL') !== '1' && !filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
        $ip = (gethostbynamel($host) ?: [])[0] ?? '';
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return ['ok' => false, 'status' => 0, 'fehler' => 'Interne Adressen sind nicht erlaubt.'];
        }
        curl_setopt($ch, CURLOPT_RESOLVE, [$host . ':' . ((int) (parse_url((string) $ziel['url'], PHP_URL_PORT) ?: 443)) . ':' . $ip]);
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => getenv('DIENSTE_LOKAL') === '1' ? (CURLPROTO_HTTPS | CURLPROTO_HTTP) : CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'User-Agent: Cleanos-Webhook', 'X-Cleanos-Ereignis: ' . $ereignis, 'X-Cleanos-Signatur: sha256=' . hash_hmac('sha256', (string) $body, $geheimnis)],
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $ok = $raw !== false && $code >= 200 && $code < 300;
    return ['ok' => $ok, 'status' => $code, 'fehler' => $ok ? '' : ($code ? "Antwort $code" : ($err !== '' ? 'nicht erreichbar' : 'Fehler'))];
}

/** Sendung vermerken (letzte 100). */
function vermerken(array $eintraege): void
{
    $w = json_lesen(ordner() . '/webhooks.json');
    $w['log'] = array_slice(array_merge(is_array($w['log'] ?? null) ? $w['log'] : [], $eintraege), -100);
    json_schreiben(ordner() . '/webhooks.json', $w);
}

function webhook_status(): array
{
    $w = webhooks();
    return [
        'ziele' => array_map(fn ($z) => ['id' => (string) ($z['id'] ?? ''), 'name' => (string) ($z['name'] ?? ''), 'url' => url_kurz((string) ($z['url'] ?? '')), 'ereignisse' => array_values((array) ($z['ereignisse'] ?? [])), 'aktiv' => !empty($z['aktiv'])], $w['ziele']),
        'geheimnisEnde' => $w['geheimnis'] !== '' ? substr($w['geheimnis'], -4) : '',
        'log' => array_reverse(array_slice($w['log'], -30)),
    ];
}

// ---------------------------------------------------------------- Schnittstellen (Übersicht, eigene Schnittstelle)

/** Stand der eigenen Schnittstelle: Schlüssel ohne Hashwert, zuletzt benutzt, wartende Einträge. */
function api_status(): array
{
    $n = json_lesen(ordner() . '/api-nutzung.json');
    return [
        'schluessel' => array_map(fn ($s) => [
            'id' => $s['id'],
            'name' => (string) ($s['name'] ?? ''),
            'ende' => (string) ($s['ende'] ?? ''),
            'rechte' => array_values((array) ($s['rechte'] ?? [])),
            'aktiv' => !empty($s['aktiv']),
            'angelegt' => (string) ($s['angelegt'] ?? ''),
            'zuletzt' => (string) ($n['zuletzt'][$s['id']] ?? ''),
        ], api_schluessel(ordner())),
        'wartend' => count(glob(ordner() . '/api/eingang/*.json') ?: []),
        'kopie' => (string) (json_lesen(ordner() . '/api/stand.json')['at'] ?? ''),
    ];
}

/** Bereiche, die mindestens ein aktiver Schlüssel lesen darf. */
function api_lesbar(): array
{
    $aus = [];
    foreach (api_schluessel(ordner()) as $s) {
        foreach (empty($s['aktiv']) ? [] : (array) ($s['rechte'] ?? []) as $r) {
            if (str_starts_with((string) $r, 'lesen.')) {
                $aus[substr((string) $r, 6)] = true;
            }
        }
    }
    return array_values(array_filter(API_LESEN, fn ($b) => isset($aus[$b])));
}

/** Kopie auf die Bereiche kürzen, die noch gelesen werden dürfen; ohne solche Bereiche ganz löschen. */
function api_stand_kuerzen(): void
{
    $datei = ordner() . '/api/stand.json';
    $d = json_lesen($datei);
    if (!$d) {
        return;
    }
    $lesbar = api_lesbar();
    if (!$lesbar) {
        @unlink($datei);
        return;
    }
    $d['daten'] = array_intersect_key((array) ($d['daten'] ?? []), array_flip($lesbar));
    // Kennung leeren: die App überträgt beim nächsten Nachsehen neu
    $d['kennung'] = '';
    json_schreiben($datei, $d);
}

/** Alle Anbindungen auf einen Blick, ohne Schlüssel. */
function verbindungen(): array
{
    $ki = json_lesen(ordner() . '/ki.json');
    $r = json_lesen(ordner() . '/routing.json');
    $ende = fn ($k) => is_string($k) && $k !== '' ? substr($k, -4) : '';
    $w = whatsapp_einstellungen(ordner());
    return [
        'ki' => ['eingerichtet' => $ende($ki['schluessel'] ?? '') !== '', 'ende' => $ende($ki['schluessel'] ?? ''), 'aktiv' => ($ki['aktiv'] ?? true) !== false],
        'google' => ['eingerichtet' => $ende($r['schluessel'] ?? '') !== '', 'ende' => $ende($r['schluessel'] ?? '')],
        'ors' => ['eingerichtet' => $ende($r['ors']['schluessel'] ?? '') !== '', 'ende' => $ende($r['ors']['schluessel'] ?? '')],
        'sms' => sms_stand(ordner()),
        'whatsapp' => ['eingerichtet' => $w !== null, 'ende' => $w ? $ende($w['token']) : ''],
        'webhooks' => ['ziele' => array_map(fn ($z) => ['id' => $z['id'], 'name' => $z['name'], 'url' => $z['url'], 'aktiv' => $z['aktiv']], webhook_status()['ziele'])],
        'api' => api_status(),
        'beschreibbar' => is_dir(ordner()) && is_writable(ordner()),
    ];
}

// ---------------------------------------------------------------- Ablauf

$cfg = app_config();
$aktion = (string) ($_GET['aktion'] ?? '');
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$erlaubt = ['fehler', 'fehler-liste', 'fehler-leeren', 'webhooks', 'webhooks-einrichten', 'webhook-senden', 'webhook-test', 'push', 'verbindungen', 'sms-einrichten', 'sms-test', 'api-schluessel', 'api-eingang', 'api-erledigt', 'api-stand'];
if (!in_array($aktion, $erlaubt, true)) {
    fehler(404, 'not_found_error', 'Unbekannte Aktion. Erlaubt: ' . implode(', ', $erlaubt) . '.');
}
if (!in_array($aktion, ['fehler-liste', 'webhooks', 'verbindungen', 'api-eingang'], true) && $methode !== 'POST') {
    fehler(405, 'invalid_request_error', 'POST erwartet.');
}
$person = person($cfg);
if ($person['rolle'] !== true) {
    if ($person['rolle'] === null) {
        fehler(503, 'api_error', 'Die Rolle in der App ließ sich gerade nicht prüfen (Microsoft Graph). Bitte gleich noch einmal versuchen.');
    }
    fehler(403, 'permission_error', 'Nur für Personen mit einer Rolle in der App (Gruppe bzw. E-Mail in config.json → access).');
}
$voll = ist_vollzugriff($cfg, $person['upn']);
if (in_array($aktion, ['fehler-liste', 'fehler-leeren', 'webhooks', 'webhooks-einrichten', 'webhook-test', 'verbindungen', 'sms-einrichten', 'sms-test', 'api-schluessel', 'api-eingang', 'api-erledigt', 'api-stand'], true) && !$voll) {
    fehler(403, 'permission_error', 'Nur mit Vollzugriff (Büro, IT).');
}

if ($aktion === 'fehler') {
    $d = inhalt();
    $liste = array_slice(array_values(array_filter((array) ($d['eintraege'] ?? []), 'is_array')), 0, MAX_JE_ANFRAGE);
    // Grenze je Person und Tag: erst zählen, dann speichern
    $frei = nutzung(function (array &$n) use ($person, $liste) {
        $schon = (int) ($n['fehler'][$person['upn']] ?? 0);
        $frei = max(0, MAX_JE_TAG - $schon);
        $n['fehler'][$person['upn']] = $schon + min($frei, count($liste));
        return $frei;
    });
    $liste = array_slice($liste, 0, $frei);
    if (!$liste) {
        antwort(['gespeichert' => 0]);
    }
    $monat = substr(heute(), 0, 7);
    $datei = fehler_datei($monat);
    if (!is_dir(dirname($datei)) && !@mkdir(dirname($datei), 0775, true)) {
        fehler(500, 'api_error', 'Ordner privat/ ist am Webspace nicht beschreibbar.');
    }
    $h = @fopen($datei, 'c+');
    if (!$h) {
        fehler(500, 'api_error', 'Ordner privat/ ist am Webspace nicht beschreibbar.');
    }
    flock($h, LOCK_EX);
    $alt = json_decode((string) stream_get_contents($h), true);
    $alt = is_array($alt) ? $alt : [];
    foreach ($liste as $e) {
        $alt[] = [
            'at' => date('c'),
            'zeit' => text_kurz($e['at'] ?? '', 40),
            'meldung' => text_kurz($e['meldung'] ?? ''),
            'quelle' => text_kurz($e['quelle'] ?? '', 200),
            'ansicht' => text_kurz($e['ansicht'] ?? '', 60),
            'version' => text_kurz($e['version'] ?? '', 40),
            'geraet' => text_kurz($e['geraet'] ?? '', 120),
            'anzahl' => max(1, min(9999, (int) ($e['anzahl'] ?? 1))),
            'wer' => $person['name'] ?: $person['upn'],
        ];
    }
    $alt = array_slice($alt, -MAX_JE_MONAT);
    ftruncate($h, 0);
    rewind($h);
    fwrite($h, json_encode($alt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flock($h, LOCK_UN);
    fclose($h);
    fehler_aufraeumen();
    antwort(['gespeichert' => count($liste)]);
}

if ($aktion === 'fehler-liste') {
    $jetzt = new DateTimeImmutable('first day of this month', new DateTimeZone('Europe/Vienna'));
    $alle = array_merge(json_lesen(fehler_datei($jetzt->modify('-1 month')->format('Y-m'))), json_lesen(fehler_datei($jetzt->format('Y-m'))));
    antwort(['eintraege' => array_reverse(array_slice($alle, -300)), 'gesamt' => count($alle)]);
}

if ($aktion === 'fehler-leeren') {
    foreach (glob(ordner() . '/fehler/*.json') ?: [] as $f) {
        @unlink($f);
    }
    antwort(['geleert' => true]);
}

if ($aktion === 'webhooks') {
    antwort(webhook_status());
}

if ($aktion === 'webhooks-einrichten') {
    $d = inhalt();
    $w = webhooks();
    $alt = [];
    foreach ($w['ziele'] as $z) {
        $alt[(string) ($z['id'] ?? '')] = $z;
    }
    $ziele = [];
    foreach (array_slice(array_values(array_filter((array) ($d['ziele'] ?? []), 'is_array')), 0, MAX_ZIELE) as $z) {
        $id = preg_match('/^[a-z0-9]{4,20}$/', (string) ($z['id'] ?? '')) ? (string) $z['id'] : bin2hex(random_bytes(4));
        $url = trim((string) ($z['url'] ?? ''));
        if ($url === '') {
            $url = (string) ($alt[$id]['url'] ?? '');
        }
        $name = text_kurz($z['name'] ?? '', 60);
        if ($name === '' || $url === '') {
            fehler(400, 'invalid_request_error', 'Bitte je Ziel einen Namen und die Adresse angeben.');
        }
        if (($p = url_problem($url)) !== '') {
            fehler(400, 'invalid_request_error', $name . ': ' . $p);
        }
        $ereignisse = array_values(array_unique(array_filter(array_map('strval', (array) ($z['ereignisse'] ?? [])), fn ($e) => (bool) preg_match(EREIGNIS_MUSTER, $e))));
        $ziele[] = ['id' => $id, 'name' => $name, 'url' => $url, 'ereignisse' => array_slice($ereignisse, 0, 30), 'aktiv' => !empty($z['aktiv'])];
    }
    $neu = $w['geheimnis'] === '' || !empty($d['neuesGeheimnis']);
    $geheimnis = $neu ? bin2hex(random_bytes(24)) : $w['geheimnis'];
    if (!json_schreiben(ordner() . '/webhooks.json', ['ziele' => $ziele, 'geheimnis' => $geheimnis, 'log' => $w['log'], 'geaendert' => date('c'), 'von' => $person['upn']])) {
        fehler(500, 'api_error', 'Ordner privat/ ist am Webspace nicht beschreibbar.');
    }
    // das Geheimnis ganz nur beim Anlegen bzw. Erneuern (für den Empfänger, der die Signatur prüft)
    antwort(webhook_status() + ($neu ? ['geheimnis' => $geheimnis] : []));
}

if ($aktion === 'verbindungen') {
    antwort(verbindungen());
}

if ($aktion === 'sms-einrichten') {
    [$status, $text] = sms_speichern(ordner(), inhalt(8192), time());
    if ($text !== '') {
        fehler($status, $status >= 500 ? 'api_error' : 'invalid_request_error', $text);
    }
    antwort(verbindungen());
}

if ($aktion === 'sms-test') {
    $an = (string) preg_replace('/\D/', '', (string) (inhalt(2048)['an'] ?? ''));
    $s = sms_einstellungen(ordner());
    if (!$s) {
        fehler(409, 'invalid_request_error', 'SMS ist noch nicht eingerichtet.');
    }
    $frei = nutzung(function (array &$n) {
        $n['smsProben'] = (int) ($n['smsProben'] ?? 0) + 1;
        return $n['smsProben'] <= MAX_SMS_PROBEN_TAG;
    });
    if (!$frei) {
        fehler(429, 'rate_limit_error', 'Für heute genug Proben (höchstens ' . MAX_SMS_PROBEN_TAG . ' am Tag).');
    }
    $f = sms_gezaehlt(ordner(), $s, $an, sms_text('Probe ' . marke()['app'] . ': SMS funktioniert.'), heute(), time());
    if ($f !== '') {
        fehler(502, 'api_error', $f);
    }
    antwort(['gesendet' => true] + verbindungen());
}

if ($aktion === 'api-schluessel') {
    $d = inhalt(8192);
    $klartext = '';
    $problem = '';
    $ok = api_sperre(ordner() . '/api.json', function (array &$a) use ($d, $person, &$klartext, &$problem) {
        $liste = array_values(array_filter((array) ($a['schluessel'] ?? []), 'is_array'));
        if (is_array($d['neu'] ?? null)) {
            $name = text_kurz($d['neu']['name'] ?? '', 60);
            $rechte = array_values(array_intersect(api_rechte(), array_map('strval', (array) ($d['neu']['rechte'] ?? []))));
            if ($name === '') {
                $problem = 'Bitte einen Namen eintragen, z. B. „Homepage“.';
            } elseif (!$rechte) {
                $problem = 'Bitte mindestens ein Recht anhaken.';
            } elseif (count($liste) >= MAX_API_SCHLUESSEL) {
                $problem = 'Höchstens ' . MAX_API_SCHLUESSEL . ' Schlüssel. Bitte zuerst einen löschen.';
            } else {
                $klartext = 'cln_' . bin2hex(random_bytes(20));
                $liste[] = ['id' => bin2hex(random_bytes(4)), 'name' => $name, 'hash' => hash('sha256', $klartext), 'ende' => substr($klartext, -4), 'rechte' => $rechte, 'aktiv' => true, 'angelegt' => date('c'), 'von' => $person['upn']];
            }
        } elseif (is_array($d['aendern'] ?? null)) {
            foreach ($liste as &$s) {
                if (($s['id'] ?? '') === (string) ($d['aendern']['id'] ?? '')) {
                    $s['aktiv'] = !empty($d['aendern']['aktiv']);
                }
            }
            unset($s);
        } elseif (is_string($d['loeschen'] ?? null)) {
            $liste = array_values(array_filter($liste, fn ($s) => ($s['id'] ?? '') !== $d['loeschen']));
        } else {
            $problem = 'Nichts zu ändern.';
        }
        $a['schluessel'] = $liste;
        return true;
    });
    if ($ok !== true) {
        fehler(500, 'api_error', 'Ordner privat/ ist am Webspace nicht beschreibbar.');
    }
    if ($problem !== '') {
        fehler(400, 'invalid_request_error', $problem);
    }
    @chmod(ordner() . '/api.json', 0600);
    api_stand_kuerzen();
    antwort(verbindungen() + ($klartext !== '' ? ['neuerSchluessel' => $klartext] : []));
}

if ($aktion === 'api-eingang') {
    antwort(['eintraege' => array_slice(api_eingang(ordner()), 0, 200), 'wartend' => count(glob(ordner() . '/api/eingang/*.json') ?: []), 'lesbar' => api_lesbar(), 'kennung' => (string) (json_lesen(ordner() . '/api/stand.json')['kennung'] ?? '')]);
}

if ($aktion === 'api-erledigt') {
    $fertig = [];
    foreach (array_slice((array) (inhalt(65536)['ids'] ?? []), 0, 200) as $x) {
        $id = (string) ($x['id'] ?? '');
        if (preg_match('/^[a-f0-9]{24}$/', $id)) {
            $fertig[$id] = ($x['stand'] ?? '') === 'verworfen' ? 'verworfen' : 'uebernommen';
        }
    }
    // erst vermerken, dann löschen: schickt das andere Programm denselben Eintrag noch einmal, entsteht kein zweiter
    $ok = api_sperre(ordner() . '/api/erledigt.json', function (array &$e) use ($fertig) {
        foreach ($fertig as $id => $stand) {
            $e[$id] = ['stand' => $stand, 'at' => date('c')];
        }
        $e = array_slice($e, -2000, null, true);
        return true;
    });
    if ($ok !== true) {
        fehler(500, 'api_error', 'Ordner privat/ ist am Webspace nicht beschreibbar.');
    }
    foreach (array_keys($fertig) as $id) {
        @unlink(ordner() . '/api/eingang/' . $id . '.json');
    }
    antwort(['erledigt' => count($fertig), 'wartend' => count(glob(ordner() . '/api/eingang/*.json') ?: [])]);
}

if ($aktion === 'api-stand') {
    $d = inhalt(MAX_API_STAND);
    $lesbar = api_lesbar();
    if (!$lesbar) {
        @unlink(ordner() . '/api/stand.json');
        antwort(['gespeichert' => []]);
    }
    $daten = array_map(fn ($l) => array_values(array_filter((array) $l, 'is_array')), array_intersect_key((array) ($d['daten'] ?? []), array_flip($lesbar)));
    if (!json_schreiben(ordner() . '/api/stand.json', ['at' => date('c'), 'kennung' => substr((string) preg_replace('/[^a-z0-9-]/', '', (string) (is_string($d['kennung'] ?? null) ? $d['kennung'] : '')), 0, 60), 'daten' => $daten])) {
        fehler(500, 'api_error', 'Ordner privat/ ist am Webspace nicht beschreibbar.');
    }
    antwort(['gespeichert' => array_keys($daten)]);
}

if ($aktion === 'push') {
    $d = inhalt(4096);
    $an = array_values(array_unique(array_filter(array_map('strval', array_slice((array) ($d['an'] ?? []), 0, 10)), fn ($t) => (bool) preg_match(THEMA_MUSTER, $t))));
    if (!$an) {
        antwort(['gesendet' => 0]);
    }
    $frei = nutzung(function (array &$n) use ($an) {
        $frei = max(0, MAX_PUSH_TAG - (int) ($n['push'] ?? 0));
        $n['push'] = (int) ($n['push'] ?? 0) + min($frei, count($an));
        return $frei;
    });
    if ($frei < count($an)) {
        fehler(429, 'rate_limit_error', 'Tagesgrenze für Push-Nachrichten erreicht.');
    }
    $server = '';
    foreach (['mitarbeiter.json', 'kundenbereich.json'] as $f) {
        $v = (string) (json_lesen(ordner() . '/' . $f)['ntfy'] ?? '');
        if ($server === '' && preg_match('#^https://[a-z0-9.-]+(:\d+)?/?$#i', $v)) {
            $server = rtrim($v, '/');
        }
    }
    $server = getenv('DIENSTE_NTFY') ?: ($server ?: 'https://ntfy.sh');
    $klick = (string) ($d['klick'] ?? '');
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $klick = $klick !== '' && filter_var($klick, FILTER_VALIDATE_URL) && in_array(parse_url($klick, PHP_URL_SCHEME), ['https', 'http'], true) && strtolower((string) parse_url($klick, PHP_URL_HOST) . (parse_url($klick, PHP_URL_PORT) ? ':' . parse_url($klick, PHP_URL_PORT) : '')) === $host ? $klick : '';
    $n = 0;
    foreach ($an as $thema) {
        // an den fremden Dienst nur ein fester Text: kein Name, kein Inhalt der Nachricht
        $body = json_encode(array_filter(['topic' => $thema, 'title' => 'Erwähnung im Chat', 'message' => 'Du wurdest im Chat erwähnt. In der App unter Cleo KI → Chat.', 'priority' => 3, 'tags' => ['speech_balloon'], 'click' => $klick ?: null], fn ($v) => $v !== null), JSON_UNESCAPED_UNICODE);
        $ch = curl_init($server);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            $n++;
        }
    }
    antwort(['gesendet' => $n]);
}

if ($aktion === 'webhook-senden' || $aktion === 'webhook-test') {
    $d = inhalt(MAX_DATEN + 1024);
    $w = webhooks();
    if ($w['geheimnis'] === '' || !$w['ziele']) {
        antwort(['gesendet' => 0, 'ziele' => 0]);
    }
    if ($aktion === 'webhook-test') {
        $ereignis = 'test';
        $daten = ['text' => 'Testereignis aus der App'];
        $ziele = array_values(array_filter($w['ziele'], fn ($z) => ($z['id'] ?? '') === (string) ($d['id'] ?? '')));
        if (!$ziele) {
            fehler(404, 'not_found_error', 'Ziel nicht gefunden.');
        }
    } else {
        $ereignis = (string) ($d['ereignis'] ?? '');
        if (!preg_match(EREIGNIS_MUSTER, $ereignis)) {
            fehler(400, 'invalid_request_error', 'Ereignis ungültig.');
        }
        $daten = is_array($d['daten'] ?? null) ? $d['daten'] : [];
        if (strlen((string) json_encode($daten)) > MAX_DATEN) {
            fehler(413, 'request_too_large', 'Daten zu groß.');
        }
        $ziele = array_values(array_filter($w['ziele'], fn ($z) => !empty($z['aktiv']) && (empty($z['ereignisse']) || in_array($ereignis, (array) $z['ereignisse'], true))));
    }
    // Tagesgrenze für alle Sendungen: erst zählen, dann senden
    $frei = nutzung(function (array &$n) use ($ziele) {
        $frei = max(0, MAX_SENDUNGEN_TAG - (int) ($n['sendungen'] ?? 0));
        $n['sendungen'] = (int) ($n['sendungen'] ?? 0) + min($frei, count($ziele));
        return $frei;
    });
    if ($frei < count($ziele)) {
        fehler(429, 'rate_limit_error', 'Tagesgrenze für Webhooks erreicht (' . MAX_SENDUNGEN_TAG . ').');
    }
    $ergebnis = [];
    $log = [];
    foreach ($ziele as $z) {
        $r = senden($z, $w['geheimnis'], $ereignis, $daten, $person);
        $ergebnis[] = ['id' => $z['id'], 'name' => $z['name'], 'ok' => $r['ok'], 'fehler' => $r['fehler']];
        $log[] = ['at' => date('c'), 'ziel' => $z['name'], 'ereignis' => $ereignis, 'ok' => $r['ok'], 'status' => $r['status'], 'fehler' => $r['fehler']];
    }
    if ($log) {
        vermerken($log);
    }
    antwort(['gesendet' => count(array_filter($ergebnis, fn ($e) => $e['ok'])), 'ziele' => count($ziele), 'ergebnis' => $ergebnis]);
}
