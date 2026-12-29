<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\Currency;

require_once __DIR__ . '/../../bootstrap.php';

use Error;
use h4kuna\Exchange\Currency\Property;
use Tester\Assert;
use Tester\TestCase;

final class PropertyTest extends TestCase
{

	public function testBasic(): void
	{
		$property = new Property(10, 1, 'DOO');
		Assert::same(.1, $property->getRate());
		Assert::same('DOO', (string) $property);
	}

	public function testRateCanNotBeChanged(): void
	{
		$property = new Property(10, 1, 'DOO');

		Assert::exception(static function () use ($property): void {
			$property->home = 2.0; // @phpstan-ignore-line
		}, Error::class);
		Assert::exception(static function () use ($property): void {
			$property->rate = 2.0; // @phpstan-ignore-line
		}, Error::class);
		Assert::same(.1, $property->getRate());
	}

}

(new PropertyTest())->run();
