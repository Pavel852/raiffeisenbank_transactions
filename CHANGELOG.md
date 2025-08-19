# Changelog – RB Premium API helper (PHP)
**Autor:** Pavel Bartoš

## PB 1.2 — 2025‑08‑19
- Přidán přepínač `todayOnly` (dotaz jen na **aktuální den** v tz *Europe/Prague*).
- Každé stránkované volání má vlastní `X-Request-Id` (lepší audit/tracing).
- Vylepšené zjišťování `PSU-IP-Address` (respektuje `X-Forwarded-For`).
- Zachovává „raw“ transakční objekty z API; sjednocování je volitelné mimo funkci.
- README v češtině + `test.php` pro rychlý start.
- Poznámky k PEM režimu (alternativa k P12).

## PB 1.1 — 2025‑08‑18
- Verze pro PHP 7.0 (bez typových hintů a null‑coalescing operatoru).
- Přidán parametr `clientId` přímo do funkce.
- Podpora PEM dvojice (cert + key) pro hostingu, kde P12 v cURL nefunguje.
- Lepší chybová hlášení (tělo odpovědi, HTTP kód).
- Dokumentováno chování 403 (subscription/práva certifikátu).

## PB 1.0 — 2025‑08‑17
- Původní ukázka se stažením výpisu (statements) a parsováním CAMT.053 (XML).
- Základní mTLS přes P12, `X-IBM-Client-Id`, `PSU-IP-Address`.
