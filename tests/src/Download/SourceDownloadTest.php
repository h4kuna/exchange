<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Download;

require_once __DIR__ . '/../../bootstrap.php';

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use GuzzleHttp\Psr7\Response;
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\CurrencyInterface;
use h4kuna\Exchange\Download\SourceDownload;
use h4kuna\Exchange\Driver\Cnb\Day as CnbDay;
use h4kuna\Exchange\Driver\Cnb\Property as CnbProperty;
use h4kuna\Exchange\Driver\Ecb\Day as EcbDay;
use h4kuna\Exchange\Driver\RB\DayBuy;
use h4kuna\Exchange\Driver\RB\DayCenter;
use h4kuna\Exchange\Driver\RB\DaySell;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\Exceptions\InvalidStateException;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Fixtures\ApiClientFactory;
use h4kuna\Exchange\RatingList\RatingListInterface;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Tester\Environment;
use Tester\TestCase;
use function array_intersect_key;
use function array_key_last;
use function iterator_to_array;

/**
 * @testCase
 */
final class SourceDownloadTest extends TestCase
{

	public function testCnb(): void
	{
		$ratingList = self::download('cnb.json', new CnbDay(refresh: 'tomorrow 14:30:00'), null);

		Assert::equal([
			'CZK' => new CnbProperty(1, 1.0, 'CZK', 'Česká Republika', 'koruna'),
			'AUD' => new CnbProperty(1, 15.269, 'AUD', 'Austrálie', 'dolar'),
			'EUR' => new CnbProperty(1, 24.215, 'EUR', 'EMU', 'euro'),
			'JPY' => new CnbProperty(100, 17.261, 'JPY', 'Japonsko', 'jen'),
			'USD' => new CnbProperty(1, 22.766, 'USD', 'USA', 'dolar'),
		], iterator_to_array($ratingList));
		Assert::same('2022-12-21T00:00:00+01:00', $ratingList->getDate()->format(DateTimeInterface::RFC3339));
		Assert::null($ratingList->getRequest());

		$expire = new DateTimeImmutable('tomorrow 15:00', new DateTimeZone('Europe/Prague'));
		Assert::same($expire->getTimestamp(), $ratingList->getExpire()?->getTimestamp());
	}

	public function testCnbRequest(): void
	{
		$client = new MockClient(static function (RequestInterface $request): Response {
			Assert::same('https://api.cnb.cz/cnbapi/exrates/daily?date=2022-12-21&lang=CZ', (string) $request->getUri());

			return ApiClientFactory::response('cnb.json');
		});

		(new SourceDownload(ApiClientFactory::create($client)))->execute(new CnbDay(), new DateTimeImmutable('2022-12-21'));
	}

	/**
	 * @return array<array{int, string, string, int}>
	 */
	protected function provideCnbError(): array
	{
		return [
			[400, '{"description":"Field: date","errorCode":"VALIDATION_ERROR"}', 'VALIDATION_ERROR: Field: date', 400],
			[503, '<html>', 'The service responded with HTTP status 503.', 503],
			[200, '{"rates":[]}', 'The response does not contain any exchange rates.', 0],
		];
	}

	/**
	 * @dataProvider provideCnbError
	 */
	public function testCnbError(
		int $statusCode,
		string $body,
		string $message,
		int $code,
	): void
	{
		$sourceDownload = new SourceDownload(ApiClientFactory::create(new MockClient(new Response($statusCode, [], $body))));

		Assert::exception(static fn () => $sourceDownload->execute(new CnbDay(), null), ServerResponseException::class, $message, $code);
	}

	/**
	 * @return array<array{string, Source}>
	 */
	protected function provideOldRatesExpireSoon(): array
	{
		return [
			['cnb.json', new CnbDay(refresh: 'today 00:00:00')],
			['ecb.xml', new EcbDay(refresh: 'today 00:00:00')],
		];
	}

	/**
	 * @dataProvider provideOldRatesExpireSoon
	 */
	public function testOldRatesExpireSoon(
		string $file,
		Source $source,
	): void
	{
		$timeZone = new DateTimeZone('Europe/Prague');
		$before = new DateTimeImmutable('now', $timeZone);
		if ((int) $before->format('N') > 5) {
			Environment::skip('New rates are not expected at the weekend.');
		}

		$expire = self::download($file, $source, null)->getExpire();
		$after = new DateTimeImmutable('now', $timeZone);

		Assert::notNull($expire);
		Assert::true($expire >= $before->modify('+30 minutes'));
		Assert::true($expire <= $after->modify('+30 minutes'));
	}

	public function testPastDoesNotExpire(): void
	{
		$ratingList = self::download('cnb.json', new CnbDay(), new DateTimeImmutable('2022-12-21'));

		Assert::null($ratingList->getExpire());
		Assert::same('2022-12-21', $ratingList->getRequest()?->format('Y-m-d'));
	}

	public function testEcb(): void
	{
		$ratingList = self::download('ecb.xml', new EcbDay(), null);
		$properties = iterator_to_array($ratingList);

		Assert::same('EUR', array_key_last($properties));
		Assert::equal([
			'USD' => new Property(1, 1 / 1.0636, 'USD'),
			'CZK' => new Property(1, 1 / 24.218, 'CZK'),
			'EUR' => new Property(1, 1.0, 'EUR'),
		], array_intersect_key($properties, ['USD' => 0, 'CZK' => 1, 'EUR' => 2]));
		Assert::same('2022-12-21T00:00:00+01:00', $ratingList->getDate()->format(DateTimeInterface::RFC3339));
	}

	public function testEcbDoesNotSupportHistory(): void
	{
		Assert::exception(
			static fn () => self::download('ecb.xml', new EcbDay(), new DateTimeImmutable('2022-12-21')),
			InvalidStateException::class,
			'Ecb does not support history.',
		);
	}

	/**
	 * @return array<array{Source, array<string, float>}>
	 */
	protected function provideRb(): array
	{
		return [
			[new DayBuy(), ['EUR' => 23.5, 'CZK' => 1.0]], // JPY is not offered
			[new DayCenter(), ['EUR' => 24.5, 'JPY' => 14.1 / 100, 'CZK' => 1.0]],
			[new DaySell(), ['EUR' => 25.5, 'JPY' => 14.6 / 100, 'CZK' => 1.0]],
		];
	}

	/**
	 * @param array<string, float> $expected
	 *
	 * @dataProvider provideRb
	 */
	public function testRb(
		Source $source,
		array $expected,
	): void
	{
		$ratingList = self::download('rb.xml', $source, null);

		Assert::same($expected, self::rates($ratingList));
		Assert::same('2026-12-23T15:17:00+01:00', $ratingList->getDate()->format(DateTimeInterface::RFC3339));
	}

	public function testEveryCallDownloadsCurrentRates(): void
	{
		$client = new MockClient([
			ApiClientFactory::response('cnb.json'),
			new Response(200, [], '{"rates":[{"validFor":"2022-12-22","order":247,"country":"EMU","currency":"euro","amount":1,"currencyCode":"EUR","rate":25}]}'),
		]);
		$sourceDownload = new SourceDownload(ApiClientFactory::create($client));

		Assert::same(24.215, $sourceDownload->execute(new CnbDay(), null)->get('EUR')->getRate());
		Assert::same(25.0, $sourceDownload->execute(new CnbDay(), null)->get('EUR')->getRate());
	}

	private static function download(
		string $file,
		Source $source,
		?DateTimeInterface $date,
	): RatingListInterface
	{
		$apiClient = ApiClientFactory::create(new MockClient(ApiClientFactory::response($file)));

		return (new SourceDownload($apiClient))->execute($source, $date);
	}

	/**
	 * @return array<string, float>
	 */
	private static function rates(RatingListInterface $ratingList): array
	{
		$rates = [];
		foreach ($ratingList as $code => $property) {
			Assert::type(CurrencyInterface::class, $property);
			$rates[$code] = $property->getRate();
		}

		return $rates;
	}

}

(new SourceDownloadTest())->run();
