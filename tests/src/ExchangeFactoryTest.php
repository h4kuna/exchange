<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests;

use DateTime;
use GuzzleHttp\Psr7\Response;
use h4kuna\Exchange\ExchangeFactory;
use h4kuna\Exchange\RatingList\CacheEntity;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Tester\TestCase;
use function uniqid;
use const TEMP_DIR;

require_once __DIR__ . '/../bootstrap.php';

final class ExchangeFactoryTest extends TestCase
{

	public function testBasic(): void
	{
		$exchangeFactory = new ExchangeFactory();
		$exchange = $exchangeFactory->create(cacheEntity: new CacheEntity(new DateTime('2000-12-18')));

		$v = $exchange->change(100, 'EUR', 'USD');

		Assert::true($v > 0);
	}

	public function testRebuild(): void
	{
		$exchangeFactory = new ExchangeFactory(
			from: 'EUR',
			to: 'CZK',
			allowedCurrencies: ['CZK', 'EUR'],
			client: new MockClient([
				self::createResponse('2026-12-28', 24),
				self::createResponse('2026-12-29', 25),
				self::createResponse('2026-12-29', 25),
			]),
			tempDir: TEMP_DIR . '/' . uniqid('factory', true),
		);

		Assert::same(24.0, $exchangeFactory->create()->change(1));
		Assert::true($exchangeFactory->rebuild());
		Assert::same(25.0, $exchangeFactory->create()->change(1));
		Assert::false($exchangeFactory->rebuild());
	}

	private static function createResponse(
		string $validFor,
		int $rate,
	): Response
	{
		return new Response(200, [], "{\"rates\":[{\"validFor\":\"$validFor\",\"order\":1,\"country\":\"EMU\",\"currency\":\"euro\",\"amount\":1,\"currencyCode\":\"EUR\",\"rate\":$rate}]}");
	}

}

(new ExchangeFactoryTest())->run();
