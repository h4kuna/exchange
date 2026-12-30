<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\RatingList;

require_once __DIR__ . '/../../bootstrap.php';

use DateTime;
use DateTimeImmutable;
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\Exceptions\UnknownCurrencyException;
use h4kuna\Exchange\RatingList\RatingList;
use Tester\Assert;
use Tester\TestCase;

final class RatingListTest extends TestCase
{

	public function testBasic(): void
	{
		$ratingList = new RatingList(new DateTimeImmutable(), null, null, [
			'CZK' => new Property(1, 1, 'CZK'),
			'EUR' => new Property(1, 26, 'EUR'),
			'USD' => new Property(10, 130, 'USD'),
		]);

		Assert::same(26.0, $ratingList['EUR']->getRate());

		Assert::exception(static fn () => $ratingList->getSafe(''), UnknownCurrencyException::class, '[empty string]');
		Assert::exception(static fn () => $ratingList->getSafe('AAA'), UnknownCurrencyException::class, 'AAA');
	}

	/**
	 * @return array<array{?DateTime, bool}>
	 */
	protected function provideIsValid(): array
	{
		return [
			[null, true], // past rates do not expire
			[new DateTime('+1 hour'), true],
			[new DateTime('-1 hour'), false],
		];
	}

	/**
	 * @dataProvider provideIsValid
	 */
	public function testIsValid(
		?DateTime $expire,
		bool $expected,
	): void
	{
		Assert::same($expected, (new RatingList(new DateTimeImmutable(), null, $expire, []))->isValid());
	}

}

(new RatingListTest())->run();
