<?php
/**
 * RB Premium API – Transaction history (raw)
 * Author: Pavel Bartoš
 * Version: PB 1.2
 *
 * Popis:
 *  - Načte transakční historii přes GET
 *    /rbcz/premium/api/accounts/{accountNumber}/{currencyCode}/transactions
 *  - Vrací plné transakční objekty (raw) jako asociativní pole
 *  - mTLS: podporuje .p12 i PEM (client cert + private key)
 *
 * Pozn.: Volitelný přepínač $options['todayOnly'] => true
 *        nastaví dotaz jen na dnešní kalendářní den (00:00–23:59.999 CET/CEST).
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);
//ini_set('log_errors', 1);
//ini_set('error_log', __DIR__ . '/php-error.log');

function rb_get_transactions($certPath, $certPassword, $accountNumber, $currency, $clientId, $options = array())
{
    $baseUrl        = isset($options['baseUrl']) ? $options['baseUrl'] : 'https://api.rb.cz';
    $acceptLanguage = isset($options['acceptLanguage']) ? $options['acceptLanguage'] : 'cs';
    $psuIp          = isset($options['psuIp'])
                        ? $options['psuIp']
                        : (php_sapi_name()==='cli'
                            ? '127.0.0.1'
                            : (isset($_SERVER['HTTP_X_FORWARDED_FOR'])
                                ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0])
                                : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1')));

    // === Období dotazu ===
    // todayOnly => vždy jen dnešní kalendářní den (bez času)
    $tz     = new DateTimeZone('Europe/Prague');
    $today  = new DateTime('today', $tz);

    if (!empty($options['todayOnly'])) {
        $dateFrom = $today->format('Y-m-d'); // RB bere 00:00:00.000 CET/CEST
        $dateTo   = $dateFrom;               // stejné datum = celý den do 23:59:59.999
    } else {
        // Výchozí posledních 30 dní (případně respektuj předané hodnoty)
        $dateTo   = isset($options['dateTo'])   ? $options['dateTo']   : $today->format('Y-m-d');
        $tmp      = clone $today;
        $dateFrom = isset($options['dateFrom']) ? $options['dateFrom'] : $tmp->sub(new DateInterval('P30D'))->format('Y-m-d');
    }

    if (!$clientId) {
        throw new RuntimeException('Chybí ClientID (pátý parametr funkce).');
    }

    // === helpery ===
    $uuidv4 = function () {
        $data = openssl_random_pseudo_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    };

    $apply_cert = function ($ch) use ($certPath, $certPassword, $options) {
        if (isset($options['keyPemPath']) && $options['keyPemPath']) {
            // PEM (client cert + private key)
            curl_setopt($ch, CURLOPT_SSLCERTTYPE, 'PEM');
            curl_setopt($ch, CURLOPT_SSLCERT, $certPath);
            curl_setopt($ch, CURLOPT_SSLKEYTYPE, 'PEM');
            curl_setopt($ch, CURLOPT_SSLKEY, $options['keyPemPath']);
            if ($certPassword !== '') {
                curl_setopt($ch, CURLOPT_SSLKEYPASSWD, $certPassword);
            }
        } else {
            // P12
            curl_setopt($ch, CURLOPT_SSLCERTTYPE, 'P12');
            curl_setopt($ch, CURLOPT_SSLCERT, $certPath);
            if ($certPassword !== '') {
                curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $certPassword);
                curl_setopt($ch, CURLOPT_SSLKEYPASSWD, $certPassword);
            }
        }
    };

    $rb_get = function ($path, $query, $headersBase) use ($baseUrl, $apply_cert, $uuidv4) {
        // Pro každý request nový X-Request-Id
        $headers = $headersBase;
        $headers[] = 'X-Request-Id: ' . $uuidv4();

        $url = $baseUrl . $path . (strpos($path, '?') === false ? '?' : '&') . http_build_query($query);
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET        => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT        => 60,
        ));
        $apply_cert($ch);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ct       = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("cURL error: $err");
        }
        curl_close($ch);
        return array('code' => $httpCode, 'body' => $response, 'contentType' => $ct);
    };

    // Společné hlavičky (bez X-Request-Id – generujeme pro každou stránku zvlášť)
    $headersBase = array(
        'Accept: application/json',
        'X-IBM-Client-Id: ' . $clientId,
        'PSU-IP-Address: ' . $psuIp,
        'Accept-Language: ' . $acceptLanguage,
    );

    // === Načti všechny stránky (raw JSON objekty) ===
    $page = 1;
    $all  = array();

    do {
        $qs = array(
            'from' => $dateFrom,                    // bez času = celý den od 00:00
            'to'   => $dateTo,                      // bez času = do 23:59:59.999
            'page' => $page,                        // první stránka = 1
        );

        $resp = $rb_get(
            '/rbcz/premium/api/accounts/' . rawurlencode($accountNumber) . '/' . rawurlencode(strtoupper($currency)) . '/transactions',
            $qs,
            $headersBase
        );

        if ($resp['code'] == 204) {
            // prázdná/neexistující stránka – konec
            break;
        }
        if ($resp['code'] != 200) {
            throw new RuntimeException("Transakční historie selhala (HTTP {$resp['code']}): {$resp['body']}");
        }

        // zachovat velká čísla jako stringy (entryReference apod.)
        $json = json_decode($resp['body'], true, 512, defined('JSON_BIGINT_AS_STRING') ? JSON_BIGINT_AS_STRING : 0);
        if (!is_array($json)) {
            throw new RuntimeException('Neplatná JSON odpověď z API.');
        }

        $txns = isset($json['transactions']) && is_array($json['transactions']) ? $json['transactions'] : array();
        foreach ($txns as $t) { $all[] = $t; }

        $lastPage = isset($json['lastPage']) ? (bool)$json['lastPage'] : true;
        $page++;
    } while (!$lastPage);

    return $all;
}

/*

$transactions = rb_get_transactions('./cert.p12','Password20.','33021','CZK','ClientID', array('todayOnly' => true) );

echo "<pre>";
print_r($transactions);
echo "</pre>";

*/


?>
