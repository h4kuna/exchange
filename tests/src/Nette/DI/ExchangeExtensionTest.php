<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Nette\DI;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Driver\Ecb\Day;
use h4kuna\Exchange\Exceptions\UnknownCurrencyException;
use h4kuna\Exchange\Exchange;
use h4kuna\Exchange\Fixtures\ContainerFactory;
use h4kuna\Exchange\Fixtures\SourceDownloadMock;
use h4kuna\Exchange\Nette\ExchangeManager;
use h4kuna\Exchange\Nette\Filters;
use h4kuna\Exchange\RatingList\RatingListCache;
use Nette\Bridges\ApplicationLatte\LatteFactory;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Tester\TestCase;
use function file_get_contents;

require_once __DIR__ . '/../../../bootstrap.php';

final class ExchangeExtensionTest extends TestCase
{

	private const array Mock = ['exchange.source.download' => SourceDownloadMock::class];

	public function testServices(): void
	{
		$container = ContainerFactory::createWithApplication([], self::Mock);

		$exchange = $container->getByType(Exchange::class);
		Assert::same('CZK', $exchange->getFrom()->getCode());
		Assert::type(ApiClient::class, $container->getByType(ApiClient::class));
		Assert::type(RatingListCache::class, $container->getByType(RatingListCache::class));
		Assert::type(Client::class, $container->getService('exchange.http.client'));
		Assert::type(ExchangeManager::class, $container->getService('exchange.exchange.manager'));
		Assert::type('object', $container->getService('application.application'));
	}

	public function testWithoutApplication(): void
	{
		$container = ContainerFactory::create([], self::Mock);

		Assert::false($container->hasService('exchange.exchange.manager'));
		Assert::type(Filters::class, $container->getService('exchange.filters'));
	}

	public function testRegisteredClientIsUsed(): void
	{
		$container = ContainerFactory::create(['driver' => Day::class], [
			'client' => [
				'type' => MockClient::class,
				'imported' => true,
			],
		]);
		$container->addService('client', new MockClient([
			new Response(200, [], (string) file_get_contents(__DIR__ . '/../../../Fixtures/ecb.xml')),
		]));

		Assert::true($container->getByType(Exchange::class)->change(1, 'EUR', 'CZK') > 0);
	}

	public function testOnlyConfiguredCurrenciesAreAllowed(): void
	{
		$strict = ContainerFactory::create([], self::Mock)->getByType(Exchange::class);
		Assert::exception(static fn () => $strict->change(1, 'GBP'), UnknownCurrencyException::class);

		$all = ContainerFactory::create(['strict' => false], self::Mock)->getByType(Exchange::class);
		Assert::same(30.0, $all->change(1, 'GBP'));
	}

	public function testLatteFilters(): void
	{
		$container = ContainerFactory::createWithApplication([
			'filters' => ['vatTo' => 'withVat'],
		], self::Mock);
		$latteFactory = $container->getByType(LatteFactory::class);
		$latte = $latteFactory->create();

		Assert::same("100,00\u{A0}Kč", $latte->invokeFilter('currency', [100]));
		Assert::same("€\u{A0}4,00", $latte->invokeFilter('currencyTo', [100, 'EUR']));
		Assert::same("121,00\u{A0}Kč", $latte->invokeFilter('vat', [100]));
		Assert::same("€\u{A0}4,84", $latte->invokeFilter('withVat', [100, 'EUR']));
	}

}

(new ExchangeExtensionTest())->run();
