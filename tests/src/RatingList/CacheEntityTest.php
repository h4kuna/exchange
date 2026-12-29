<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\RatingList;

require_once __DIR__ . '/../../bootstrap.php';

use DateTimeImmutable;
use DateTimeZone;
use h4kuna\Exchange\RatingList\CacheEntity;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class CacheEntityTest extends TestCase
{

	public function testKeyIsForDayInTimeZoneOfSource(): void
	{
		$newYork = new CacheEntity(new DateTimeImmutable('2022-12-21 23:30', new DateTimeZone('America/New_York')));
		$prague = new CacheEntity(new DateTimeImmutable('2022-12-22', new DateTimeZone('Europe/Prague')));

		Assert::same('2022-12-22', $newYork->date?->format('Y-m-d'));
		Assert::same($prague->cacheKeyAll, $newYork->cacheKeyAll);
		Assert::same($prague->cacheKeyTtl, $newYork->cacheKeyTtl);
		Assert::contains('2022-12-22', $newYork->cacheKeyAll);
	}

	public function testTodayIsCurrent(): void
	{
		$current = new CacheEntity();
		$today = new CacheEntity(new DateTimeImmutable('now', new DateTimeZone('America/Adak')));

		Assert::null($today->date);
		Assert::same($current->cacheKeyAll, $today->cacheKeyAll);
	}

}

(new CacheEntityTest())->run();
