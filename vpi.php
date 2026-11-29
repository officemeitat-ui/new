<?php
// Indexzahlen des Verbraucherpreisindex (VPI) für die Wertsicherung der Daueraufträge (Fakturierung → Daueraufträge →
// „Indexzahlen“ → „Von Statistik Austria holen“).
//
// Die App fragt hier am eigenen Webspace (der Browser darf die Daten von Statistik Austria nicht direkt laden). Diese
// Datei holt nur die eine, feste Open-Data-Datei des VPI 2020 (Statistik Austria, CC BY 4.0) und gibt sie unverändert als
// Text weiter; gelesen wird sie in der App (core/vertrag-online.js → parseVpi). Kein Ziel von außen, keine Firmendaten.
// Die Datei bleibt 12 Stunden im Zwischenspeicher; ist Statistik Austria nicht erreichbar, kommt der letzte Stand
// (bis 40 Tage alt). Antwort: { csv, stand (Unix-Zeit), quelle, alt (true: letzter Stand) } bzw. 502 mit { fehler }.
//
// Für Prüfungen ohne Netz: Umgebungsvariable VPI_QUELLE (Pfad oder Adresse) statt der festen Adresse – nur am Server
// setzbar, nicht über die Anfrage.

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const VPI_QUELLE = 'https://data.statistik.gv.at/data/OGD_vpi20_VPI_2020_1.csv';
const VPI_FRISCH = 12 * 3600;
const VPI_HOECHSTENS_ALT = 40 * 86400;
const VPI_GROESSE = 8 * 1024 * 1024;

function vpi_antwort(int $status, array $daten): void
{
    http_response_code($status);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE);
    exit;
}

$quelle = (string) (getenv('VPI_QUELLE') ?: VPI_QUELLE);
$cache = rtrim(sys_get_temp_dir(), '/\\') . '/app-vpi-' . substr(hash('sha256', $quelle), 0, 12) . '.csv';
$alt = is_file($cache) ? (int) filemtime($cache) : 0;

if ($alt && time() - $alt < VPI_FRISCH) {
    vpi_antwort(200, ['csv' => (string) file_get_contents($cache), 'stand' => $alt, 'quelle' => 'Statistik Austria, VPI 2020 (CC BY 4.0)', 'alt' => false]);
}

$text = false;
if (preg_match('#^https://#', $quelle)) {
    $ctx = stream_context_create(['http' => ['timeout' => 20, 'header' => "User-Agent: Webspace-VPI/1.0\r\n", 'ignore_errors' => false], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $text = @file_get_contents($quelle, false, $ctx, 0, VPI_GROESSE);
} elseif (is_file($quelle)) {
    $text = @file_get_contents($quelle, false, null, 0, VPI_GROESSE);
}

// nur etwas, das wie die VPI-Datei aussieht (Text mit Strichpunkten und Zahlen), in den Zwischenspeicher
if (is_string($text) && strlen($text) > 50 && preg_match('/;/', $text) && preg_match('/\d{2,3}[,.]\d/', $text)) {
    @file_put_contents($cache, $text, LOCK_EX);
    vpi_antwort(200, ['csv' => $text, 'stand' => time(), 'quelle' => 'Statistik Austria, VPI 2020 (CC BY 4.0)', 'alt' => false]);
}
if ($alt && time() - $alt < VPI_HOECHSTENS_ALT) {
    vpi_antwort(200, ['csv' => (string) file_get_contents($cache), 'stand' => $alt, 'quelle' => 'Statistik Austria, VPI 2020 (CC BY 4.0)', 'alt' => true]);
}
vpi_antwort(502, ['fehler' => 'Statistik Austria ist gerade nicht erreichbar. Bitte später noch einmal versuchen oder die Indexzahl von Hand eintragen.']);
