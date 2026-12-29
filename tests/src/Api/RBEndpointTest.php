<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Api;

require_once __DIR__ . '/../../bootstrap.php';

use DateTimeImmutable;
use GuzzleHttp\Psr7\Response;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Fixtures\ApiClientFactory;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Tester\TestCase;
use function file_get_contents;

/**
 * @testCase
 */
final class RBEndpointTest extends TestCase
{

	public function testNewestListIsUsed(): void
	{
		$client = new MockClient(static function (RequestInterface $request): Response {
			Assert::same(
				'https://www.rb.cz/frontend-controller/backend-data/currency/listDataXml?filtered=true&date=2026-12-23',
				(string) $request->getUri(),
			);

			return ApiClientFactory::response('rb.xml');
		});

		$response = ApiClientFactory::create($client)->rb()->rates(new DateTimeImmutable('2026-12-23'));

		Assert::same('2026-12-23T15:17:00.000+01:00', $response->effectiveDateFrom);
		Assert::count(2, $response->rates);
		[$eur, $jpy] = $response->rates;
		Assert::same('EUR', $eur->currencyFrom);
		Assert::same(1, $eur->unitsFrom);
		Assert::same(23.5, $eur->buy);
		Assert::same(24.5, $eur->center);
		Assert::same(25.5, $eur->sell);
		Assert::same(100, $jpy->unitsFrom);
		Assert::same(0.0, $jpy->buy);
	}

	public function testDateWithoutRates(): void
	{
		$rb = ApiClientFactory::create(new MockClient(new Response(200, [], '<CurrencyList/>')))->rb();

		Assert::exception(
			static fn () => $rb->rates(new DateTimeImmutable('1990-01-01')),
			ServerResponseException::class,
			'The response does not contain any exchange rates.',
		);
	}

	public function testHtmlPage(): void
	{
		$body = (string) file_get_contents(__DIR__ . '/../../Fixtures/rb.failed.no.xml.html');

		$forbidden = ApiClientFactory::create(new MockClient(new Response(403, [], $body)))->rb();
		Assert::exception(static fn () => $forbidden->rates(null), ServerResponseException::class, 'The service responded with HTTP status 403.', 403);

		$ok = ApiClientFactory::create(new MockClient(new Response(200, [], $body)))->rb();
		Assert::exception(static fn () => $ok->rates(null), ServerResponseException::class, 'The response is not a valid XML.');
	}

}

(new RBEndpointTest())->run();
