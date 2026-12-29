# exchange v8: struktura podle ares a JSON API ČNB

Stav: schváleno 29. 12. 2026

## Záměr

- `h4kuna/exchange` má mít stejnou strukturu jako `h4kuna/ares` v4 (vzor friendsofapi/boilerplate).
- ČNB vydala JSON API, driver ho má používat místo stahování txt souboru.

## Cíle

- `ApiClient` s endpointy ČNB, ECB a RB, které vrací typované odpovědi a jdou použít i samostatně.
- Kurzy ČNB z `https://api.cnb.cz/cnbapi/exrates/daily`.
- Každá chyba služby skončí výjimkou, na kterou zareaguje záloha v `RatingListCache`.

## Co se pro uživatele nezmění

- `new ExchangeFactory(...)` včetně všech parametrů, `Exchange`, `RatingList`, `RatingListCache`.
- `new CacheEntity($date, new Day())` a konstruktory driverů (`$timeZone`, `$refresh`).
- Drivery `Cnb\Day`, `Ecb\Day`, `RB\DayBuy`, `RB\DaySell`, `RB\DayCenter` a obsah `Cnb\Property` (české názvy, doplněné CZK na prvním místě).

## Mimo rozsah

- Další endpointy ČNB (PRIBOR, CZEONIA, průměry, `fxrates`). Struktura je umožní doplnit později.
- Zpřístupnění `Property::$rate` a `$code` jako private (jsou označené `@deprecated`).
- Podezřelá podmínka v `RatingList::isValid()` a malá písmena v `Exchange::change()`.
- Úprava `exchange-nette`. Přijde jako samostatný krok, protože potřebuje vydanou v8.

## Varianty

| Varianta | Výhody a nevýhody |
|---|---|
| **A: v8 podle ares (vybraná)** | Stejná struktura jako ares, endpointy použitelné samostatně. Rozbije vlastní implementace `Source` a zapojení v `exchange-nette`. |
| B: v7.2, jen vnitřek `Cnb\Day` | Nic se nerozbije, ale struktura zůstane jiná než v ares. |

Milan vybral A 29. 12. 2026.

## Návrh

```
src/
  ApiClient.php                      cnb(), ecb(), rb()
  Api/Cnb/CnbEndpoint.php            daily(?DateTimeInterface $date): DailyRatesResponse
  Api/Cnb/DailyRatesResponse.php     datum + list<Rate>
  Api/Cnb/Rate.php
  Api/Cnb/CnbErrorResponse.php       errorCode, description
  Api/Ecb/EcbEndpoint.php            daily(): DailyRatesResponse
  Api/RB/RBEndpoint.php              rates(?DateTimeInterface $date): RatesResponse
  Http/HttpApiEndpoint.php           GET, odeslání, hydratace
  Http/CreatableFromArray.php
  Http/Hydrator/{Hydrator,ModelHydrator,JsonHydrator,XmlHydrator}.php
  Exceptions/ServerResponseException.php
```

### Tok dat

`RatingListCache` → `SourceDownload` → `Source` (driver) → `ApiClient` → endpoint → typovaná odpověď.
Driver odpověď převede na `SourceData` se seznamem `CurrencyInterface`.

### Rozhraní `Source`

```php
interface Source
{
	public function getTimeZone(): DateTimeZone;

	/** @throws ServerResponseException */
	public function download(ApiClient $apiClient, ?DateTimeInterface $date): SourceData;
}
```

`makeUrl()`, `createSourceData()` a `createProperty()` zmizí. Statické `$url` se přesune z driverů na endpointy.
Vlastní driver pro jinou banku si HTTP klienta vezme v konstruktoru.

### `SourceDownload`

- Konstruktor: `(ApiClient $apiClient, array $allowedCurrencies)`.
- Dál počítá expiraci, filtruje povolené měny a vynechává nulové kurzy.
- Zruší se cache odpovědí v paměti. Klíčem je dnešní datum, takže dlouho běžící proces po `rebuild()` ve 14:32
  dostane kurzy stažené ráno. Kurzy ukládá už `RatingListCache`. Cena: kdo použije `DayBuy`, `DaySell`
  i `DayCenter` najednou, pošle tři požadavky místo jednoho.

### Chyby

- `ServerResponseException` implementuje `ClientExceptionInterface`, na rozdíl od ares. `RatingListCache` podle něj
  pozná, že má vrátit uložené kurzy. Nahradí `XmlResponseFailedException`.
- Vyhodí se při chybě spojení, statusu jiném než 200, nečitelném JSON nebo XML, hodnotě jiného typu a prázdném
  seznamu kurzů. ČNB i RB vrací pro datum bez dat status 200 a prázdný obsah.
- U ČNB zpráva obsahuje `errorCode` a `description` z odpovědi.
- ECB s datem dál vyhodí `InvalidStateException`.

### Rozdíly proti ares

- Bez `RequestBuilder`, `JsonBody` a stream factory: všechny tři služby používají jen GET bez těla.
- `ApiClient` proto dostane `RequestFactoryInterface` přímo a `ExchangeFactory` nepotřebuje nový parametr.

### Ostatní

- `ExchangeFactory` nastaví vestavěnému Guzzle timeouty jako ares: 5 s na spojení, 15 s na požadavek.
- Hlavička `X-Powered-By` se začne opravdu posílat, dnes se výsledek `withHeader()` zahazuje.
- `composer.json`: `nette/utils` jako přímá závislost, `strictphp/http-clients` do `require-dev`.
- Klíč v cache zůstane `all.v7.1`, uložené objekty se nemění a cache z v7.1 platí dál. (Upraveno při implementaci.)
- Když v cache zůstane jen klíč `.ttl` a kurzy chybí, `RatingListCache::build()` je stáhne znovu místo výjimky
  `Cache is broken`. (Doplněno při implementaci.)
- README, changelog s postupem přechodu a `docs export-ignore` v `.gitattributes`.

## Testy

- Unit testy endpointů, driverů a `SourceDownload` bez sítě přes `MockClient` a uložené odpovědi, včetně všech
  chybových stavů a návratu k uloženým kurzům.
- Stávající E2E testy proti ČNB, ECB a RB zůstanou.
- Nepoužívané `Fixtures/HttpFactory`, `SourceListBuilder`, txt soubory a `createExchangeFactory()` v bootstrapu se smažou.
- Hotovo znamená zelené `composer qa` v kontejneru.

## Ověřeno 29. 12. 2026

- JSON a txt mají shodné kurzy pro 30. 12. 2000 (kódy, množství, kurzy) a 23. 12. 2026 (navíc i české názvy).
- `date=1990-01-01` vrací `{"rates":[]}`, neplatné datum status 400 s JSON chybou, budoucí datum poslední známé kurzy.
