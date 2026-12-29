<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Api;

require_once __DIR__ . '/../../bootstrap.php';

use DateTimeImmutable;
use Exception;
use GuzzleHttp\Psr7\Response;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Fixtures\ApiClientFactory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class CnbEndpointTest extends TestCase
{

	public function testDaily(): void
	{
		$client = new MockClient(static function (RequestInterface $request): Response {
			Assert::same('GET', $request->getMethod());
			Assert::same('https://api.cnb.cz/cnbapi/exrates/daily?date=2022-12-21', (string) $request->getUri());
			Assert::same('h4kuna/exchange', $request->getHeaderLine('X-Powered-By'));

			return ApiClientFactory::response('cnb.json');
		});

		$response = ApiClientFactory::create($client)->cnb()->daily(new DateTimeImmutable('2022-12-21'));

		Assert::same('2022-12-21', $response->validFor);
		Assert::count(4, $response->rates);
		$rate = $response->rates[2];
		Assert::same('2022-12-21', $rate->validFor);
		Assert::same(246, $rate->order);
		Assert::same('Japonsko', $rate->country);
		Assert::same('jen', $rate->currency);
		Assert::same(100, $rate->amount);
		Assert::same('JPY', $rate->currencyCode);
		Assert::same(17.261, $rate->rate);
	}

	public function testDailyWithoutDate(): void
	{
		$client = new MockClient(static function (RequestInterface $request): Response {
			Assert::same('https://api.cnb.cz/cnbapi/exrates/daily', (string) $request->getUri());

			return ApiClientFactory::response('cnb.json');
		});

		Assert::same('2022-12-21', ApiClientFactory::create($client)->cnb()->daily(null)->validFor);
	}

	/**
	 * @return array<array{int, string, string, int}>
	 */
	protected function provideError(): array
	{
		return [
			[400, '{"description":"Field: date","errorCode":"VALIDATION_ERROR"}', 'VALIDATION_ERROR: Field: date', 400],
			[503, '<html>', 'The service responded with HTTP status 503.', 503],
			[500, '{}', 'The service responded with HTTP status 500.', 500],
			[200, '<html>', 'Syntax error%A?%', 4],
			[200, '"foo"', 'Expected object in response, got string.', 0],
			[200, '{"rates":[]}', 'The response does not contain any exchange rates.', 0],
			[200, '{"rates":[{"validFor":"2022-12-21","amount":1,"currencyCode":"EUR"}]}', 'The response contains missing or invalid value "rate".', 0],
			[200, '{"rates":[{"validFor":"2022-12-21","amount":1,"currencyCode":"EUR","rate":"24"}]}', '%a%must be of type float, string given%A?%', 0],
			[200, '{"rates":["foo"]}', '%a%must be of type array, string given%A?%', 0],
		];
	}

	/**
	 * @dataProvider provideError
	 */
	public function testError(
		int $statusCode,
		string $body,
		string $message,
		int $code,
	): void
	{
		$cnb = ApiClientFactory::create(new MockClient(new Response($statusCode, [], $body)))->cnb();

		Assert::exception(static fn () => $cnb->daily(null), ServerResponseException::class, $message, $code);
	}

	public function testConnectionError(): void
	{
		$cnb = ApiClientFactory::create(new MockClient(static function (): never {
			throw new class ('Timeout') extends Exception implements ClientExceptionInterface {

			};
		}))->cnb();

		Assert::exception(static fn () => $cnb->daily(null), ServerResponseException::class, 'Timeout');
	}

}

(new CnbEndpointTest())->run();
