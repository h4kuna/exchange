<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Nette;

use DateTimeImmutable;
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\Exchange;
use h4kuna\Exchange\Nette\ExchangeManager;
use h4kuna\Exchange\RatingList\RatingList;
use Mockery;
use Mockery\MockInterface;
use Nette\Http\IResponse;
use Nette\Http\Request;
use Nette\Http\UrlScript;
use Override;
use Tester\Assert;
use Tester\TestCase;
use function assert;

require_once __DIR__ . '/../../bootstrap.php';

final class ExchangeManagerTest extends TestCase
{

	public function testCurrencyFromQuery(): void
	{
		$response = Mockery::mock(IResponse::class);
		$response->shouldReceive('setCookie')->once()->with('currency', 'USD', '+6 month');

		Assert::same(['USD'], self::init('?currency=usd', [], $response));
	}

	/**
	 * @dataProvider provideInvalidQuery
	 */
	public function testInvalidQuery(string $query): void
	{
		$response = Mockery::mock(IResponse::class);
		$response->shouldReceive('deleteCookie')->once()->with('currency');

		Assert::same([], self::init($query, [], $response));
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function provideInvalidQuery(): array
	{
		return [
			'nothing' => [''],
			'unknown currency' => ['?currency=xxx'],
			'array' => ['?currency[]=usd'],
		];
	}

	public function testCurrencyFromCookie(): void
	{
		$response = Mockery::mock(IResponse::class);
		$response->shouldReceive('setCookie')->once()->with('currency', 'EUR', '+6 month');

		Assert::same([], self::init('', ['currency' => 'EUR'], $response));
	}

	/**
	 * @param array<string, string> $cookies
	 * @return list<string> codes from the event onChangeCurrency
	 */
	private static function init(
		string $query,
		array $cookies,
		MockInterface $response,
	): array
	{
		$exchange = new Exchange('EUR', new RatingList(new DateTimeImmutable(), null, null, [
			'EUR' => new Property(1, 25.0, 'EUR'),
			'USD' => new Property(1, 20.0, 'USD'),
		]));
		$request = new Request(new UrlScript("https://example.com/$query"), cookies: $cookies);

		assert($response instanceof IResponse);

		$codes = [];
		$manager = new ExchangeManager($exchange, $request, $response);
		$manager->onChangeCurrency[] = static function (mixed $presenter, string $code) use (&$codes): void {
			$codes[] = $code;
		};
		$manager->init(null);

		return $codes;
	}

	#[Override]
	protected function tearDown(): void
	{
		Mockery::close();
	}

}

(new ExchangeManagerTest())->run();
