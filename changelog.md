# Changelog

## v8.1.1

- The Nette extension supports `h4kuna/number-format` 7. If the options `zeroClear` or `round` in your configuration are integers, replace them by the constants, e.g. `h4kuna\Format\Number\Round::BY_CEIL`.

## v8.1

- `h4kuna/critical-cache` 3 is required. The cache and its locks are still stored in the filesystem, the cache of v8.0 stays valid.
- `symfony/lock` replaces `malkusch/lock` and is installed automatically. Remove `malkusch/lock` from your project if nothing else uses it.
- Only one process downloads the rates, the others wait for them.
- `h4kuna\CriticalCache\Exceptions\LockFailedException` is thrown when the storage of locks does not work.
- If you pass your own lock to `CacheLockingFactory`, follow the [upgrade guide](https://github.com/h4kuna/critical-cache/blob/main/changelog.md) of `critical-cache`.

## v8.0

CNB rates are downloaded from its [JSON API](https://api.cnb.cz/cnbapi/swagger-ui.html) instead of the txt file and the library has a new internal structure: [ApiClient](./src/ApiClient.php) with one endpoint for each bank.

### Does it affect me?

**Do you use only `ExchangeFactory`, `Exchange`, `CacheEntity` and the built-in drivers?** They are created and called the same way as in v7.1. Check only [`isValid()` and unknown currencies](#behaviour-changes).

**Do you have your own driver, do you create `SourceDownload` or `RatingListCache` yourself, or do you use the properties `$rate` and `$code` of a currency?** Continue with [API changes](#api-changes).

The minimum is PHP 8.3, v7.1 works with PHP 8.2. The rates are downloaded again after the upgrade, the cache of v7.1 is not used.

### Behaviour changes

- **BC break:** `Exchange::isValid()` and `RatingList::isValid()` return `true` until the rates expire. The result was inverted, remove the negation if you have worked around it.
- **BC break:** `Exchange::change()`, `getFrom()` and `getTo()` throw `UnknownCurrencyException` for an unknown currency instead of `TypeError`. Lower case codes are accepted.
- **BC break:** every failure of the bank throws `ServerResponseException`, it replaces `XmlResponseFailedException` and in the drivers also `InvalidStateException` for an unexpected format. It implements `Psr\Http\Client\ClientExceptionInterface`.
- **BC break:** an attempt to change the rates, e.g. `unset($exchange['EUR'])`, throws [LogicException](./src/Exceptions/LogicException.php), the class `FrozenMethodException` was removed.
- An invalid time zone or refresh time of a driver throws the same `LogicException`, the original exception is in `getPrevious()`.
- The built-in Guzzle client has a timeout: 5 seconds for the connection and 15 seconds for the whole request. Your own client keeps its settings.
- `Driver\Ecb\Day` refreshes the rates at 16:00, when ECB publishes them, instead of midnight.
- `RatingListCache::rebuild()` always downloads new rates, `SourceDownload` does not keep responses in memory.

### API changes

| v7.1 | v8.0 |
|---|---|
| `Source::makeUrl()`, `createSourceData()`, `createProperty()` | `Source::download(ApiClient $apiClient, ?DateTimeInterface $date): SourceData` |
| `new SourceDownload($client, $requestFactory, $allowedCurrencies)` | `new SourceDownload($apiClient)` |
| `new RatingListCache($cache, $sourceDownload)` | `new RatingListCache($cache, $sourceDownload, $allowedCurrencies)` |
| `SourceData::$properties` is `iterable` | list of `CurrencyInterface`, the class is readonly |
| static `$url` of the drivers | static `$url` of `EcbEndpoint` and `RBEndpoint`, the URL of CNB can not be changed |
| `XmlResponseFailedException` | `ServerResponseException` |
| `Property::$rate`, `Property::$code` | `Property::getRate()`, `Property::getCode()` |
| `Driver\Cnb\Property` with `$country` and `$name` | `Currency\Property`, the names are in the response of `ApiClient::cnb()` |
| `Currency\Property` can be extended | final, implement `CurrencyInterface` |
| other public properties of `Property`, `Exchange::$ratingList` and `CacheEntity` | readonly |
| `Utils::stroke2point()`, `Utils::createSimpleXMLElement()` | removed |

An example of a driver is in the [readme](./README.md#own-driver).

### New

- [ApiClient](./src/ApiClient.php) with endpoints `cnb()`, `ecb()` and `rb()` returns typed responses, it can be used without `Exchange`, `cnb()` offers the whole API of CNB
- [extension for Nette](./src/Nette/README.md), it replaces the package `h4kuna/exchange-nette`, see [how to upgrade](./src/Nette/README.md#upgrade-from-h4kunaexchange-nette)
- `ExchangeFactory::rebuild()` downloads new rates to the cache, use it in cron
- `h4kuna/critical-cache` 2, Guzzle 8 and `guzzlehttp/psr7` 3 are supported

### Fixed

- the last stored rates are used also when the bank responds with an error status, broken content or without rates
- when CNB or ECB publishes the rates late, the old ones are returned and new ones are tried every 30 minutes, not the next day
- more factories with different `allowedCurrencies` may share one cache, they overwrote the rates of each other
- the requested date is converted to the time zone of the bank also for the cache key, rates of another day could be returned
- `isset($exchange['eur'])` accepts lower case codes like `$exchange['eur']`
- rates missing in the cache are downloaded again instead of the exception `Cache is broken.`
- header `X-Powered-By` is really sent
- Nette extension: `defaultFormat` works, a currency without own format uses it; the parameter in the URL sent as an array (`?currency[]=`) is ignored

### Dependencies

- [h4kuna/cnb-api](https://github.com/h4kuna/cnb-api) downloads the rates of CNB
- `nette/utils` 3.2.11+ or 4.0.12+ is required
- `nette/caching` older than 3.3.1 and `malkusch/lock` older than 3.0 can not be installed, the default cache does not work with them
- `nette/di` older than 3.1 and `h4kuna/number-format` older than 6.0.4 can not be installed, the Nette extension does not work with them

## v7.1
- `Exchange::modify()` was removed, replace by ExchangeFactory
- `Exchange::transfer()` was removed, use change($amount, $from, $to) and getTo($to) of getFrom($from)
- improve [RatingListCache.php](./src/RatingList/RatingListCache.php)
- remove dependency `h4kuna/serialize-polyfill`

## v7.0

- for your temporary rate implement by own RatingList
- custom driver must be to use in Builder, see to ExchangeFactory
- cache is implemented by PSR-6, provided by [h4kuna/critical-cache](//github.com/h4kuna/critical-cache)
- remove dependency on Guzzle, PSR-7, PRS-17 and PSR-18 ready
- remove dependency on h4kuna/data-type, nette/safe-stream, nette/utils
- access for currency use RatingList instead of Exchange, Exchange::getRatingList()['EUR']
- support php 8.0+
- the methods that are preserved are the same prototype and behavior
- CookieManager moved [this extension](//github.com/h4kuna/exchange-nette)
- remove dependency on h4kuna/number-format
- Formats.php and Filters.php moved [this extension](//github.com/h4kuna/exchange-nette)
- add lazy mode for create Driver, Client, HttpFactory

## v6.0

- support php 7.1+
- use type hints
- api is same like v5.0


## v5.0

Dependency on Nette framework was removed, If you want, follow [this extension](//github.com/h4kuna/exchange-nette). Minimal php is 5.5+. Api is changed, not compatible with older version.


## v4.0

Here is [older version](//github.com/h4kuna/exchange/tree/v4.2.2).
