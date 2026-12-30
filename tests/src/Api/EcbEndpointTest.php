<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Api;

require_once __DIR__ . '/../../bootstrap.php';

use GuzzleHttp\Psr7\Response;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Fixtures\ApiClientFactory;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class EcbEndpointTest extends TestCase
{

	public function testDaily(): void
	{
		$client = new MockClient(static function (RequestInterface $request): Response {
			Assert::same('https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml', (string) $request->getUri());

			return ApiClientFactory::response('ecb.xml');
		});

		$response = ApiClientFactory::create($client)->ecb()->daily();

		Assert::same('2022-12-21', $response->time);
		Assert::same('USD', $response->rates[0]->currency);
		Assert::same(1.0636, $response->rates[0]->rate);
	}

	/**
	 * @return array<array{int, string, string}>
	 */
	protected function provideError(): array
	{
		return [
			[503, '', 'The service responded with HTTP status 503.'],
			[200, 'foo', 'The response is not a valid XML.'],
			[200, '<Envelope/>', 'The response does not contain any exchange rates.'],
			[
				200,
				'<Envelope><Cube><Cube><Cube currency="USD" rate="1"/><Cube currency="CZK" rate="2"/></Cube></Cube></Envelope>',
				'The response contains missing or invalid value "time".',
			],
			[
				200,
				'<Envelope><Cube><Cube time="2022-12-21"><Cube currency="USD" rate="0"/><Cube currency="CZK" rate="2"/></Cube></Cube></Envelope>',
				'The response contains missing or invalid value "rate".',
			],
		];
	}

	/**
	 * @dataProvider provideError
	 */
	public function testError(
		int $statusCode,
		string $body,
		string $message,
	): void
	{
		$ecb = ApiClientFactory::create(new MockClient(new Response($statusCode, [], $body)))->ecb();

		Assert::exception(static fn () => $ecb->daily(), ServerResponseException::class, $message);
	}

}

(new EcbEndpointTest())->run();
