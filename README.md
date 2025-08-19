# RB Premium API – Transakční historie (PHP)
**Autor:** Pavel Bartoš  •  **Verze:** PB 1.2  •  **Datum:** 2025‑08‑19

Tento balíček obsahuje ukázky a návod, jak v PHP (7.0+) číst **transakční historii** účtu přes **RB Premium API** (endpoint `GET /rbcz/premium/api/accounts/{accountNumber}/{currencyCode}/transactions`).

- Podporuje mTLS klientský certifikát **P12** i **PEM** (cert + private key)
- Vrací „raw“ transakční objekty přesně podle JSONu z API
- Volitelný přepínač `todayOnly` pro načtení **celého aktuálního dne** (00:00–23:59.999 v Evropa/Praha)
- Vzorový skript `test.php` pro rychlý běh a ladění
- Tento README vysvětluje **kde získat ClientID** a **jak vytvořit klientský certifikát v IB**

> Pozn.: Jde o **Premium API** pro firemní klienty RB (nikoli PSD2/TPP). Musíte mít aktivní **subscription** v RB Developer Portálu a správně nastavená **oprávnění** k účtu pro daný certifikát v Internetovém bankovnictví (IB).

---

## 1) Požadavky
- **PHP 7.0+** (rozšíření: `curl`, `openssl`, `json`, `dom`)
- Přístup na internet z hostingu/ser­veru na `https://api.rb.cz:443`
- **ClientID** (hlavička `X-IBM-Client-Id`)
- **Klientský certifikát** pro mTLS (P12 **nebo** PEM dvojice)

---

## 2) Jak získat **ClientID** (RB Developer Portál)
1. Otevřete **developers.rb.cz** a přihlaste se.
2. Vytvořte **novou aplikaci** (např. „Moje integrace“).
3. V detailu aplikace vyberte **Premium API** a **subscribe** (záleží, zda máte sandbox/produkci).
4. V detailu aplikace uvidíte svoje **ClientID** – to posíláte do hlavičky `X-IBM-Client-Id`.

> Pokud volání vrací **403 INSUFFICIENT_RIGHTS / „You cannot consume this service“**, nejčastěji aplikace **není přihlášena k produktu/plánu** nebo certifikát **nemá oprávnění** pro daný účet/metodu v IB (viz níže).

---

## 3) Jak vytvořit **klientský certifikát** v Internetovém bankovnictví RB (IB)
1. Přihlaste se do IB (internetové bankovnictví RB).
2. V menu **Nastavení** najděte sekci **API / Certifikáty** (případně „Správa certifikátů“).
3. **Vytvořte nový certifikát** pro přístup k Premium API.
4. **Přiřaďte oprávnění** (minimálně „Transakční historie / Get transactions“) a **konkrétní účty**, ke kterým má mít přístup.
5. Certifikát **stáhněte jako PKCS#12 (.p12)** a nastavte **heslo**.
6. Nahrajte `.p12` na server. Pokud váš PHP/cURL neumí P12, převeďte na **PEM**:
   ```bash
   # certifikát (bez klíče)
   openssl pkcs12 -in klient.p12 -clcerts -nokeys -out clientcert.pem
   # privátní klíč
   openssl pkcs12 -in klient.p12 -nocerts -out clientkey.pem -nodes
   ```
7. V kódu použijte buď P12 (jedna cesta + heslo), nebo PEM dvojici (`clientcert.pem` + `clientkey.pem`).

---

## 4) Rychlé spuštění (test.php)
Soubor `test.php` (viz níže v repozitáři) obsahuje minimální příklad:
- načte funkci `rb_get_transactions(...)` z vašeho souboru (např. `rb_get_transactions.php`),
- zavolá endpoint transakční historie,
- vytiskne počet a několik prvních transakcí,
- zapne logování chyb do `php-error.log`.

> Upravte proměnné `CERT_PATH`, `CERT_PASS`, `ACCOUNT`, `CURRENCY`, `CLIENT_ID`. Pro **dnešní den** nastavte `todayOnly => true`.

---

## 5) Parametry funkce
```php
rb_get_transactions(
  string $certPath,       // .p12 nebo client cert PEM
  string $certPassword,   // heslo k .p12 nebo k PEM klíči (pokud je šifrovaný)
  string $accountNumber,  // číslo účtu bez předčíslí a bez kódu banky
  string $currency,       // ISO-4217 (např. "CZK")
  string $clientId,       // X-IBM-Client-Id
  array  $options = [     // volitelné
    'todayOnly'      => true|false,          // jen dnešek (00:00–23:59.999 CET/CEST)
    'dateFrom'       => 'YYYY-MM-DD|ISO8601',
    'dateTo'         => 'YYYY-MM-DD|ISO8601',
    'acceptLanguage' => 'cs'|'en',           // default 'cs'
    'psuIp'          => 'x.x.x.x',           // IP koncového uživatele
    'keyPemPath'     => '/cesta/clientkey.pem', // pokud použijete PEM režim
    'baseUrl'        => 'https://api.rb.cz',
  ]
): array // pole „raw“ transakčních objektů
```

---

## 6) Nejčastější chyby a řešení
- **403 INSUFFICIENT_RIGHTS / „You cannot consume this service“**  
  ➜ Aplikace **není subscribed** k Premium API v developer portálu **nebo** certifikát v IB **nemá oprávnění** k metodě/účtu. Zkontrolujte obě místa a případně stáhněte **nový .p12** po změně práv.
- **401 UNAUTHORISED / invalid certificate**  
  ➜ Špatný certifikát/klíč/heslo, nebo mTLS se nenavázalo. Ověřte cesty a hesla, případně zkuste PEM režim.
- **HTTP 500/ cURL error**  
  ➜ Zapněte `display_errors`, `error_reporting(E_ALL)` a přesměrujte `CURLOPT_VERBOSE` do logu. Zkontrolujte `phpinfo()` (`curl`, `openssl`, `dom`, `json`).

---

## 7) Bezpečnost
- Soubory s klíčem/PKCS#12 držte mimo webroot, práva **600**, vlastníkem uživatel PHP-FPM.
- Nikdy nelogujte plná tajemství (hesla, privátní klíče).
- `PSU-IP-Address` posílejte co **nejbližší IP koncového uživatele** (za proxy použijte první z `X-Forwarded-For`).

---

## 8) Changelog
Viz `CHANGELOG.md` (verze PB 1.2 přidává `todayOnly`, per‑page `X‑Request‑Id`, README a test).

---

## 9) Podpora
Dotazy a úpravy směřujte přímo do skriptu nebo v rámci interní komunikace.
PB pavel.bartos.pb@gmail.com
