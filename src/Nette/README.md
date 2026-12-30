# Exchange for Nette

The extension registers `Exchange` to the DI container, adds Latte filters for prices and remembers the currency chosen by the visitor.

It is a part of `h4kuna/exchange` since v8, it replaces the package [h4kuna/exchange-nette](https://github.com/h4kuna/exchange-nette). See [how to upgrade](#upgrade-from-h4kunaexchange-nette).

## Installation

```sh
composer require h4kuna/exchange h4kuna/number-format h4kuna/dir nette/di guzzlehttp/guzzle nette/caching
```

- `guzzlehttp/guzzle` is the default HTTP client and request factory. If a service of the type `Psr\Http\Client\ClientInterface` or `Psr\Http\Message\RequestFactoryInterface` is registered in the container, it is used instead.
- `h4kuna/dir` and `nette/caching` are required by the default cache.
- `nette/application` and `nette/http` are needed to initialize `ExchangeManager` automatically on each presenter, see [Request](#request).

## Registration
The first step is to register the extension.
```neon
extensions:
    exchangeExtension: h4kuna\Exchange\Nette\DI\ExchangeExtension
```
The extension is ready to use, the other configuration is optional. By default, three currencies are defined: CZK, EUR and USD. The first currency (CZK by default) is the default currency of `Exchange`. Currencies have a default format provided by [h4kuna/number-format](https://github.com/h4kuna/number-format), where you can find the documentation.

## Configuration

For the format options of a currency, read [h4kuna/number-format](https://github.com/h4kuna/number-format). Currencies defined in your configuration are merged with the default ones, use `currencies!:` if you want to replace them.

Both versions 6 and 7 of `h4kuna/number-format` are supported. Version 7 accepts only the constants in `zeroClear` and `round`, as in the example below, not integers.

```neon
exchangeExtension:
    currencies:
        czk: # upper / lower case of the currency code does not matter
            decimals: 3
            decimalPoint: '.'
            thousandsSeparator: ','
            zeroIsEmpty: true
            emptyValue: '-'
            zeroClear: h4kuna\Format\Number\Parameters\ZeroClear::DECIMALS
            mask: '1 ⎵' # ⎵ is the placeholder for the unit
            showUnitIfEmpty: false
            nbsp: true
            unit: Kč
            round: h4kuna\Format\Number\Round::BY_CEIL

        usd:
            unit: '$'
        gbp: [] # use defaultFormat, the unit is the currency code
    driver: h4kuna\Exchange\Driver\Cnb\Day # class implementing h4kuna\Exchange\Driver\Source, default is Cnb\Day
    session: false # also save the selected currency to the session, by default only to the cookie
    vat: 21 # VAT in percent
    strict: true # enabled by default, only the defined currencies are available, e.g. ['CZK', 'EUR', 'USD'], false allows all currencies of the bank
    defaultFormat: [] # format of the currencies without own format, the value is an array like "currencies.czk" above, without the unit
    managerParameter: 'currency' # name of the parameter for the query, cookie and session
    tempDir: %tempDir% # temporary directory for the cache
    filters: # the extension defines four filters for Latte, you can rename them
        currency: currency
        currencyTo: currencyTo
        vat: vat
        vatTo: vatTo
```

## Latte
Now we have four new filters.
```latte
{=100|currency}            {* format in the default currency, optional arguments: from, to *}
{=100|vat}                 {* add VAT and format, optional arguments: from, to *}
{=100|currencyTo:'EUR'}    {* convert from the default currency to EUR and format *}
{=100|vatTo:'EUR'}         {* add VAT, convert to EUR and format *}
```

## Request
If `nette/application` and the `http` and `session` extensions are registered, `ExchangeManager` is initialized for every presenter. It reads the currency code from the query parameter, the cookie or the session (in this order), checks that the currency exists and saves it to the cookie (and to the session if `session: true`). When the code comes from the query, the `onChangeCurrency($presenter, $code)` event is triggered.
```url
/?currency=USD
```

## Other services

These services are autowired:

- `h4kuna\Exchange\Exchange` - converts prices
- `h4kuna\Exchange\RatingList\RatingListCache` - `rebuild()` downloads new rates, see [cron](#rebuild-by-cron)
- `h4kuna\Exchange\ApiClient` - typed responses of the banks

### Rebuild by cron

Pass the same driver as in the configuration, the default one is `Cnb\Day`. When to run it is described in [caching](../../README.md#rebuild-by-cron).

```php
use h4kuna\Exchange\Driver\Cnb\Day;
use h4kuna\Exchange\RatingList\CacheEntity;
use h4kuna\Exchange\RatingList\RatingListCache;

/** @var RatingListCache $ratingListCache from the DI container */
$ratingListCache->rebuild(new CacheEntity(null, new Day()));
```

## Upgrade from h4kuna/exchange-nette

1. Replace the package:
   ```sh
   composer remove h4kuna/exchange-nette
   composer require h4kuna/exchange:^8.0 h4kuna/number-format h4kuna/dir nette/di
   ```
   The old package also required `latte/latte` and `nette/http`, add them if your project does not have them in its `composer.json`.
2. Change the namespaces:

   | h4kuna/exchange-nette | h4kuna/exchange v8 |
   |---|---|
   | `h4kuna\Exchange\DI\ExchangeExtension` | `h4kuna\Exchange\Nette\DI\ExchangeExtension` |
   | `h4kuna\Exchange\ExchangeManager` | `h4kuna\Exchange\Nette\ExchangeManager` |
   | `h4kuna\Exchange\Filters` | `h4kuna\Exchange\Nette\Filters` |
3. Read the [changelog of v8](https://github.com/h4kuna/exchange/blob/main/changelog.md).

The configuration and the names of the services are the same.
