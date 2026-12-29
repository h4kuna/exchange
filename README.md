Exchange
-------
[![Downloads this Month](https://img.shields.io/packagist/dm/h4kuna/exchange.svg)](https://packagist.org/packages/h4kuna/exchange)
[![Latest Stable Version](https://poser.pugx.org/h4kuna/exchange/v/stable?format=flat)](https://packagist.org/packages/h4kuna/exchange)
[![Coverage Status](https://coveralls.io/repos/github/h4kuna/exchange/badge.svg?branch=main)](https://coveralls.io/github/h4kuna/exchange?branch=main)
[![Total Downloads](https://poser.pugx.org/h4kuna/exchange/downloads?format=flat)](https://packagist.org/packages/h4kuna/exchange)
[![License](https://poser.pugx.org/h4kuna/exchange/license?format=flat)](https://packagist.org/packages/h4kuna/exchange)

Part of the [h4kuna PHP libraries](https://github.com/h4kuna/library), see the overview of all packages.

Exchange is a PHP library for working with currencies: it downloads exchange rates and converts prices between currencies.

The changes between versions, including the upgrade to v8, are in the [changelog](changelog.md).

## Framework extensions

- [Nette extension](//github.com/h4kuna/exchange-nette)

## Installation via composer

Requires PHP 8.2 or newer.

```sh
composer require h4kuna/exchange
```

Optional packages used by the default setup of `ExchangeFactory`:
```sh
composer require guzzlehttp/guzzle guzzlehttp/psr7 h4kuna/dir malkusch/lock nette/caching
```

- `guzzlehttp/guzzle` and `guzzlehttp/psr7` are the default PSR-18 HTTP client and PSR-17 request factory; you can pass your own implementation instead. The default client has a timeout of 5 seconds for the connection and 15 seconds for the whole request.
- `h4kuna/dir`, `nette/caching` and `malkusch/lock` are used to build the default cache with locking; you can pass your own `RatingListCache` or `CacheLockingFactoryInterface` instead.
- The extension `ext-simplexml` is needed for the drivers `Ecb` and `RB`.

The cache is PSR-16 based, provided by [h4kuna/critical-cache](//github.com/h4kuna/critical-cache).

## How to use

Create the [Exchange](src/Exchange.php) object by [ExchangeFactory](src/ExchangeFactory.php). The default driver for downloading rates is [Cnb](src/Driver/Cnb/Day.php) (Czech National Bank), [here are the others](src/Driver): `Ecb\Day` (European Central Bank, current rates only) and `RB\DayBuy`, `RB\DaySell`, `RB\DayCenter` (Raiffeisenbank).

Or create `Exchange` with your own exchange rates, for example:

- 25 CZK = 1 EUR
- 20 CZK = 1 USD

```php
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\Exchange;
use h4kuna\Exchange\ExchangeFactory;
use h4kuna\Exchange\RatingList\RatingList;

{ # by factory
	$exchangeFactory = new ExchangeFactory(
		from: 'eur',
		to: 'usd',
		allowedCurrencies: [
			'CZK',
			'USD',
			'eur', // lower case will be changed to upper case
		],
	);

	$exchange = $exchangeFactory->create();
}

{ # or custom RatingList, the results below are for these rates
	$ratingList = new RatingList(new DateTimeImmutable(), new DateTimeImmutable(), null, [
		'EUR' => new Property(1, 25.0, 'EUR'),
		'USD' => new Property(1, 20.0, 'USD'),
		'CZK' => new Property(1, 1.0, 'CZK'),
	]);
	$exchange = new Exchange('EUR', $ratingList, 'USD');
}

echo $exchange->change(100) . PHP_EOL; // EUR -> USD = 125

// currency codes are case-insensitive, an unknown currency throws UnknownCurrencyException
echo $exchange->change(100, 'CZK') . PHP_EOL; // CZK -> USD = 5
echo $exchange->change(100, null, 'CZK') . PHP_EOL; // EUR -> CZK = 2500
echo $exchange->change(100, 'USD', 'CZK') . PHP_EOL; // USD -> CZK = 2000
```

### Change driver and date

Download historical exchange rates. This creates a new instance of Exchange with the historical rates.

```php
use h4kuna\Exchange\Driver\Cnb\Day;
use h4kuna\Exchange\RatingList\CacheEntity;

$exchangePast = $exchangeFactory->create(cacheEntity: new CacheEntity(new DateTime('2000-12-30'), new Day));
echo $exchangePast->change(100) . PHP_EOL;
```

The second argument of `CacheEntity` is the driver, e.g. `new CacheEntity(null, new \h4kuna\Exchange\Driver\Ecb\Day)` for the current ECB rates. ECB does not support history, `InvalidStateException` is thrown for a date in the past.

The driver of CNB uses the [JSON API](https://api.cnb.cz/cnbapi/swagger-ui.html). If the bank has no rates for the requested date, [ServerResponseException](src/Exceptions/ServerResponseException.php) is thrown.

### Own driver

Implement [Source](src/Driver/Source.php) and pass it to `CacheEntity`. The method `download()` returns `SourceData` with a list of currencies. If the source is not one of the banks in `ApiClient`, pass your own HTTP client to the constructor of the driver. Throw an exception implementing `Psr\Http\Client\ClientExceptionInterface` when the download fails, the last stored rates are used then.

```php
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\Download\SourceData;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\RatingList\CacheEntity;

final class MyDriver implements Source
{

	public function getTimeZone(): DateTimeZone
	{
		return new DateTimeZone('Europe/Prague');
	}

	public function download(ApiClient $apiClient, ?DateTimeInterface $date): SourceData
	{
		return new SourceData(
			new DateTimeImmutable('today', $this->getTimeZone()), // the rates are valid for this day
			'today 14:30:00', // refresh time
			[
				new Property(1, 1.0, 'CZK'),
				new Property(1, 25.0, 'EUR'),
			],
		);
	}

}

$exchange = $exchangeFactory->create('EUR', 'CZK', new CacheEntity(null, new MyDriver()));
```

### Use endpoints directly

[ApiClient](src/ApiClient.php) returns typed responses of the banks, without cache.

```php
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Http\Hydrator\JsonHydrator;
use h4kuna\Exchange\Http\Hydrator\XmlHydrator;

$apiClient = new ApiClient(new Client(), new HttpFactory(), new JsonHydrator(), new XmlHydrator());

$response = $apiClient->cnb()->daily(new DateTime('2026-12-23'));
echo $response->validFor . PHP_EOL; // 2026-12-23
foreach ($response->rates as $rate) {
	echo "$rate->amount $rate->currencyCode = $rate->rate CZK" . PHP_EOL;
}

$apiClient->ecb()->daily();
$apiClient->rb()->rates(null); // null is for the current rates
```

### Array access and iteration

```php
use h4kuna\Exchange\Currency\Property;
/* @var $property Property */
$property = $exchange['EUR'];
var_dump($property);
echo PHP_EOL;

foreach ($exchange as $code => $property) {
	/* @var $property Property */
	var_dump($code, $property);
}
```

## Caching

By default the cache is stored in the directory `h4kuna/exchange` in the system temporary directory. Set your own absolute path by the argument `tempDir`:

```php
use h4kuna\Exchange\ExchangeFactory;

$exchangeFactory = new ExchangeFactory(tempDir: __DIR__ . '/temp');
```

The cache of current rates expires 30 minutes after the refresh time of the driver, which is the `$refresh` argument of its constructor. For `Cnb\Day` it is `today 14:30:00`, so the cache expires at 15:00, for `Ecb\Day` it is `today 16:00:00`. Historical rates do not expire.

If CNB or ECB has not published new rates after the refresh time on a working day, the old ones are returned and the download is repeated after 30 minutes. A public holiday looks the same, so the download is repeated until midnight.

### Rebuild by cron

Rebuild the cache by cron, then no request on the server has to wait for the download. Run it within the last 29 minutes before the cache expires, for `Cnb\Day` every day at 14:32.

Create `RatingListCache` yourself and share it with `ExchangeFactory`:

```php
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use h4kuna\CriticalCache\PSR16\Locking\CacheLockingFactory;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Download\SourceDownload;
use h4kuna\Exchange\Driver\Cnb\Day;
use h4kuna\Exchange\ExchangeFactory;
use h4kuna\Exchange\Http\Hydrator\JsonHydrator;
use h4kuna\Exchange\Http\Hydrator\XmlHydrator;
use h4kuna\Exchange\RatingList\CacheEntity;
use h4kuna\Exchange\RatingList\RatingListCache;
use h4kuna\Exchange\Utils;

$apiClient = new ApiClient(new Client(['timeout' => 15]), new HttpFactory(), new JsonHydrator(), new XmlHydrator());
$ratingListCache = new RatingListCache(
	(new CacheLockingFactory(__DIR__ . '/temp'))->create(),
	new SourceDownload($apiClient),
	Utils::transformCurrencies(['CZK', 'EUR', 'USD']), // the argument allowedCurrencies of ExchangeFactory is not used here
);

$exchangeFactory = new ExchangeFactory(ratingListCache: $ratingListCache);

// in the cron
$ratingListCache->rebuild(new CacheEntity(null, new Day()));
```
