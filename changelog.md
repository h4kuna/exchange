# Changelog

## v8.0

`ExchangeFactory`, `Exchange`, `CacheEntity` and the constructors of the drivers are used the same way as in v7.1, the rates are downloaded again after the upgrade.

- `Driver\Cnb\Day` downloads rates from the [JSON API of CNB](https://api.cnb.cz/cnbapi/swagger-ui.html) instead of the txt file
- add [ApiClient](./src/ApiClient.php) with endpoints `cnb()`, `ecb()` and `rb()`, they return typed responses
- **BC break:** `Driver\Source` has only `getTimeZone()` and `download(ApiClient $apiClient, ?DateTimeInterface $date): SourceData`, methods `makeUrl()`, `createSourceData()` and `createProperty()` were removed
- **BC break:** `Download\SourceData` is readonly and its `$properties` is a list of `CurrencyInterface`
- **BC break:** `Download\SourceDownload` accepts only `ApiClient`, allowed currencies are the third argument of `RatingListCache`
- **BC break:** static `$url` moved from the drivers to `CnbEndpoint`, `EcbEndpoint` and `RBEndpoint`
- **BC break:** `XmlResponseFailedException` was replaced by `ServerResponseException`, it is thrown for every failure of the service
- **BC break:** `Utils::stroke2point()` and `Utils::createSimpleXMLElement()` were removed, `Utils::createFromFormat()` throws `ServerResponseException`
- **BC break:** `Exchange::isValid()` and `RatingList::isValid()` return `true` until the rates expire, the result was inverted
- **BC break:** `Exchange::change()`, `getFrom()` and `getTo()` throw `UnknownCurrencyException` for an unknown currency instead of `TypeError`, lower case codes are accepted
- the requested date is converted to the time zone of the source also for the cache key, rates of another day could be returned
- all currencies are stored in the cache and filtered after loading, more factories with different `allowedCurrencies` may share it
- `Driver\Cnb\Day` returns old rates and tries to download new ones every 30 minutes when CNB publishes them late, old rates were cached until the next day
- the last stored rates are used also when the service responds with an error status, broken content or without rates
- `RatingListCache::build()` downloads the rates again when they are missing in the cache, instead of the exception `Cache is broken.`
- `RatingListCache::rebuild()` always downloads new rates, `SourceDownload` does not keep responses in memory
- `h4kuna/critical-cache` 2 is supported
- `nette/caching` older than 3.3.1 and `malkusch/lock` older than 3.0 can not be installed, the default cache does not work with them
- Guzzle 8 and `guzzlehttp/psr7` 3 are supported
- the built-in Guzzle client has a timeout of 15 seconds, 5 seconds for the connection
- header `X-Powered-By` is really sent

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
