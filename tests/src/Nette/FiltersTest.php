<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Nette;

use h4kuna\Exchange\Fixtures\ContainerFactory;
use h4kuna\Exchange\Fixtures\SourceDownloadMock;
use h4kuna\Exchange\Nette\Filters;
use h4kuna\Format\Number\Parameters\ZeroClear;
use h4kuna\Format\Number\Round;
use Nette\Schema\Helpers;
use Tester\Assert;
use Tester\TestCase;
use function assert;

require_once __DIR__ . '/../../bootstrap.php';

final class FiltersTest extends TestCase
{

	public function testFormat(): void
	{
		$filters = self::createFilters([]);

		Assert::same(80.0, $filters->change(100, 'USD', 'EUR'));
		Assert::same(125.0, $filters->changeTo(100, 'USD'));
		Assert::same(121.0, $filters->vat(100));
		Assert::same("96.80\u{A0}€", $filters->formatVat(100, 'USD', 'EUR'));
		Assert::same("151,25\u{A0}USD", $filters->formatVatTo(100, 'USD'));
		Assert::same("125,00\u{A0}USD", $filters->formatTo(100, 'USD'));
	}

	public function testCurrencyWithoutFormat(): void
	{
		Assert::same("83,33\u{A0}GBP", self::createFilters([])->formatTo(100, 'GBP'));
	}

	public function testDefaultFormat(): void
	{
		$filters = self::createFilters(['defaultFormat' => ['decimals' => 0]]);

		Assert::same("83\u{A0}GBP", $filters->formatTo(100, 'GBP'));
		Assert::same("125,00\u{A0}USD", $filters->formatTo(100, 'USD'));
	}

	public function testFormatOptionsFromConstants(): void
	{
		$filters = self::createFilters([
			'defaultFormat' => [
				'round' => Round::BY_CEIL,
				'zeroClear' => ZeroClear::DECIMALS,
			],
		]);

		Assert::same("83,34\u{A0}GBP", $filters->formatTo(100, 'GBP'));
		Assert::same("2,5\u{A0}GBP", $filters->formatTo(3, 'GBP'));
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private static function createFilters(array $config): Filters
	{
		$config['currencies'] = [
			Helpers::PreventMerging => true,
			'eur' => ['decimalPoint' => '.', 'unit' => '€'],
			'usd' => ['unit' => 'USD'],
			'gbp' => [],
		];
		$container = ContainerFactory::create($config, [
			'exchange.source.download' => SourceDownloadMock::class,
		]);
		$filters = $container->getService('exchange.filters');
		assert($filters instanceof Filters);

		return $filters;
	}

}

(new FiltersTest())->run();
