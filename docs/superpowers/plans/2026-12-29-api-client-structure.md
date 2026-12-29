# exchange v8: implementační plán

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Převést `exchange` na strukturu `ares` v4 a ČNB na JSON API.

**Architecture:** `ApiClient` vytváří endpointy, ty vrací typované odpovědi přes hydratory. Drivery (`Source`) odpověď převedou na `SourceData`, `SourceDownload` z ní složí `RatingList`.

**Tech Stack:** PHP 8.2+, PSR-7/17/18, nette/utils, Nette Tester, strictphp/http-clients (MockClient).

**Spec:** `docs/superpowers/specs/2026-12-29-api-client-structure-design.md`

## Global Constraints

- PHP `>=8.2`, `nette/utils: ^3.2.11 || ^4.0.12`, `strictphp/http-clients: ^1.0.1` v `require-dev`.
- Veřejné API `ExchangeFactory`, `CacheEntity`, `Exchange`, `RatingList`, `RatingListCache` a konstruktory driverů se nemění.
- Vše se spouští v kontejneru: `docker compose exec php sh -c 'cd exchange && composer qa'`.
- Pravidla `~/configs/home/claude/generate-code.md`. Commity až na pokyn.

## Review Focus

- ČNB vrátí 503 s HTML: použijí se uložené kurzy (Task 3).
- Datum bez dat (200 a prázdný seznam): `ServerResponseException`, ne prázdný `RatingList` (Task 1).
- `rebuild()` podruhé tentýž den: stáhne nová data (Task 2).
- RB kurz s prázdným elementem: měna se vynechá, ostatní zůstanou (Task 2).
- Hodnota jiného typu v JSON: `ServerResponseException`, ne `TypeError` (Task 1).

### Task 1: HTTP vrstva a endpointy

**Files:** Create `src/ApiClient.php`, `src/Http/**`, `src/Api/{Cnb,Ecb,RB}/**`, `src/Exceptions/ServerResponseException.php`, `tests/src/Api/{Cnb,Ecb,RB}EndpointTest.php`, `tests/Fixtures/{cnb.json,rb.xml}`; Modify `composer.json`.

**Interfaces (Produces):**
- `ApiClient::__construct(ClientInterface $httpClient, RequestFactoryInterface $requestFactory, Hydrator $jsonHydrator, Hydrator $xmlHydrator)`, `cnb(): CnbEndpoint`, `ecb(): EcbEndpoint`, `rb(): RBEndpoint`
- `CnbEndpoint::daily(?DateTimeInterface $date): Cnb\DailyRatesResponse` (`string $validFor`, `non-empty-list<Cnb\Rate> $rates`), `$url = 'https://api.cnb.cz/cnbapi'`
- `EcbEndpoint::daily(): Ecb\DailyRatesResponse` (`string $time`, `non-empty-list<Ecb\Rate> $rates`)
- `RBEndpoint::rates(?DateTimeInterface $date): RB\RatesResponse` (`string $effectiveDateFrom`, `non-empty-list<RB\Rate> $rates`)
- `ServerResponseException extends RuntimeException implements ClientExceptionInterface`

- [x] Testy endpointů: URL a query, `X-Powered-By: h4kuna/exchange`, hodnoty z odpovědi, chybové stavy (400 s JSON, 503 HTML, prázdné kurzy, špatný typ, chyba spojení)
- [x] Implementace, testy zelené

### Task 2: Drivery a `SourceDownload`

**Files:** Modify `src/Driver/**`, `src/Download/{SourceData,SourceDownload}.php`, `src/Utils.php`; Create `tests/src/Download/SourceDownloadTest.php`; Delete `src/Exceptions/XmlResponseFailedException.php`.

**Interfaces:**
- `Source::getTimeZone(): DateTimeZone`, `Source::download(ApiClient $apiClient, ?DateTimeInterface $date): SourceData`
- `SourceData(DateTimeImmutable $date, string $refresh, list<CurrencyInterface> $properties)`
- `SourceDownload(ApiClient $apiClient, array<string, int> $allowedCurrencies)`
- `Utils::createFromFormat()` vyhodí `ServerResponseException`; `stroke2point()` a `createSimpleXMLElement()` zmizí

- [x] Testy: CZK první u ČNB, `Cnb\Property` s českými názvy, EUR poslední u ECB, buy/sell/center u RB, filtr měn, expirace, dvě stažení = dva požadavky, nulový kurz vynechán
- [x] Implementace, testy zelené

### Task 3: `ExchangeFactory`, cache a úklid

**Files:** Modify `src/ExchangeFactory.php`, `tests/src/RatingList/RatingListCacheTest.php`, `tests/bootstrap.php`, `phpcs.xml`; Delete `tests/Fixtures/{HttpFactory,SourceListBuilder}.php` a txt soubory.

- [x] Test: `rebuild()` s 200, pak s 503, `build()` vrátí uložené kurzy
- [x] Implementace, Guzzle s timeouty 15 s a 5 s
- [x] `composer qa` zelené včetně E2E

### Task 4: Dokumentace

- [x] README (`ApiClient`, vlastní driver, chyby), changelog v8 s postupem přechodu, `docs export-ignore` v `.gitattributes`
- [x] Závěrečné review celého diffu
