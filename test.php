<?php
/**
 * RB Premium API – Transaction history (raw)
 * Author: Pavel Bartoš
 * Version: PB 1.2
 *
 * test.php – rychlý integrační test
 * ----------------------------------
 * - Načte funkci rb_get_transactions(...) z vašeho souboru
 * - Vytiskne počet a několik prvních transakcí
 * - Lze přepnout mezi P12 a PEM režimem
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');

// 1) ZDE UPRAVTE CESTU K FUNKCI
//   Pokud máte funkci v souboru s jiným názvem, upravte název níže.
require __DIR__ . '/rb.inc.php';

// 2) KONFIGURACE TESTU
$CERT_PATH = __DIR__ . '/cert.p12';     // P12 nebo client cert PEM (viz níže PEM režim)
$CERT_PASS = 'pass..';                 // heslo k .p12 (nebo k PEM klíči, pokud je šifrovaný)
$ACCOUNT   = '33021';                  // číslo účtu bez předčíslí a bez kódu banky
$CURRENCY  = 'CZK';
$CLIENT_ID = 'id';                     // X-IBM-Client-Id z Developer Portálu

// Volitelné parametry
$options = array(
    'todayOnly'      => true,  // ← jen dnešní den (00:00–23:59.999 v tz Europe/Prague)
    // 'dateFrom'    => '2025-08-19', // pokud todayOnly=false, můžete použít ručně
    // 'dateTo'      => '2025-08-19',
    // 'acceptLanguage' => 'cs',
    // 'psuIp'          => '203.0.113.10',
    // PEM režim (pokud P12 na hostingu nefunguje):
    // 'keyPemPath'  => __DIR__ . '/clientkey.pem',
    // 'baseUrl'     => 'https://api.rb.cz',
);

// 3) VOLÁNÍ A VÝSTUP
function dump_ex($e) {
    echo "<pre>EXCEPTION: " . get_class($e) . "\n";
    echo $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
    echo $e->getTraceAsString() . "</pre>";
}

try {
    $transactions = rb_get_transactions($CERT_PATH, $CERT_PASS, $ACCOUNT, $CURRENCY, $CLIENT_ID, $options);

    header('Content-Type: text/html; charset=utf-8');
    echo "<h3>RB Premium API – test (PB 1.2)</h3>";
    echo "<p>Počet transakcí: <strong>" . count($transactions) . "</strong></p>";

    echo "<pre>";
    // vytiskni max 3 transakce pro náhled
    $preview = array_slice($transactions, 0, 3);
    print_r($preview);
    echo "</pre>";

} catch (Error $e) {
    dump_ex($e);
} catch (Exception $e) {
    dump_ex($e);
}
