<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests\RatingList;

require_once __DIR__ . '/../../bootstrap.php';

use Closure;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use GuzzleHttp\Psr7\Response;
use h4kuna\CriticalCache\PSR16\CacheLocking;
use h4kuna\CriticalCache\PSR16\Locking\CacheLockingFactory;
use h4kuna\CriticalCache\Utils\Dependency;
use h4kuna\Dir\TempDir;
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\Download\SourceDownload;
use h4kuna\Exchange\Download\SourceDownloadInterface;
use h4kuna\Exchange\Driver\Cnb\Day;
use h4kuna\Exchange\Fixtures\ApiClientFactory;
use h4kuna\Exchange\RatingList\CacheEntity;
use h4kuna\Exchange\RatingList\RatingList;
use h4kuna\Exchange\RatingList\RatingListCache;
use Mockery\MockInterface;
use Nette\Utils\FileSystem;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\SimpleCache\CacheInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Tester\TestCase;
use function array_keys;
use function is_int;
use function iterator_to_array;
use function mock;
use function uniqid;
use const TEMP_DIR;

final class RatingListCacheTest extends TestCase
{

	public function testSuccessBuild(): void
	{
		$ratingList = self::createRatingList();
		$cacheLocking = self::createCacheLocking($ratingList);
		$source = self::createSourceDownload();
		$source->shouldReceive('execute')
			->andReturn($ratingList);

		$ratingListCache = new RatingListCache($cacheLocking, $source);

		$list = $ratingListCache->build(new CacheEntity());

		Assert::same($ratingList, $list);
	}

	public function testBackupBuild(): void
	{
		$ratingList = self::createRatingList();
		$ratingList2 = self::createRatingList();
		$cache = self::createCache();
		$cache->shouldReceive('get')
			->andReturn($ratingList2);

		$cacheLocking = self::createCacheLocking($ratingList, $cache, 6800);
		$cacheLocking->shouldReceive('set')
			->with('h4kuna.Exchange.Driver.Cnb.Day.all.v8', $ratingList2);
		$source = self::createSourceDownload();
		$source->shouldReceive('execute')
			->withArgs(static function (): void {
				throw new class extends Exception implements ClientExceptionInterface {

				};
			});

		$ratingListCache = new RatingListCache($cacheLocking, $source);

		$ratingListActual = $ratingListCache->build(new CacheEntity());
		Assert::same($ratingList2, $ratingListActual);
	}

	public function testRebuild(): void
	{
		$ratingList = self::createRatingList();
		$ratingList2 = self::createRatingList();

		/** @var MockInterface&CacheLocking $cacheLocking */
		$cacheLocking = mock(CacheLocking::class);
		$cacheLocking->makePartial();
		$cacheLocking
			->shouldReceive('get')
			->with('h4kuna.Exchange.Driver.Cnb.Day.ttl')
			->andReturn($ratingList, $ratingList2);

		$cacheLocking
			->shouldReceive('set')
			->with('h4kuna.Exchange.Driver.Cnb.Day.all.v8', $ratingList2)
			->andReturn(true);
		$cacheLocking
			->shouldReceive('set')
			->withArgs(static function (string $key, mixed $value, mixed $ttl = null): bool {
				if ($key !== 'h4kuna.Exchange.Driver.Cnb.Day.ttl') {
					return false;
				}
				Assert::type('string', $value);
				self::assertTtl(5000, $ttl);

				return true;
			})
			->andReturn(true);

		$source = self::createSourceDownload();
		$source->shouldReceive('execute')
			->andReturn($ratingList2);

		$ratingListCache = new RatingListCache($cacheLocking, $source);

		$result = $ratingListCache->rebuild(new CacheEntity());
		Assert::true($result);
	}

	public function testNotingByLoadBuild(): void
	{
		$ratingList = self::createRatingList();
		$ratingList2 = self::createRatingList();
		$cache = self::createCache();

		$cacheLocking = self::createCacheLocking($ratingList, $cache, load: static fn () => true);
		$cacheLocking->shouldReceive('get')
			->andReturn($ratingList2);
		$cacheLocking->shouldReceive('set')
			->andReturn(true);

		$cacheLocking->shouldReceive('load')
			->withArgs(static function () {
				return true;
			});
		$source = self::createSourceDownload();
		$source->shouldReceive('execute')
			->withArgs(static function (): void {
				throw new class extends Exception implements ClientExceptionInterface {

				};
			});

		$ratingListCache = new RatingListCache($cacheLocking, $source);

		$ratingListActual = $ratingListCache->build(new CacheEntity());
		Assert::same($ratingList2, $ratingListActual);
	}

	public function testFatalFailedBuild(): void
	{
		$ratingList = self::createRatingList();
		$cache = self::createCache();
		$cache->shouldReceive('get')
			->andReturn(null);

		$cacheLocking = self::createCacheLocking($ratingList, $cache);
		$source = self::createSourceDownload();
		$source->shouldReceive('execute')
			->withArgs(static function (): void {
				throw new class extends Exception implements ClientExceptionInterface {

				};
			});

		$ratingListCache = new RatingListCache($cacheLocking, $source);

		Assert::exception(static fn () => $ratingListCache->build(new CacheEntity()), ClientExceptionInterface::class);
	}

	public function testStoredRatesAreUsedWhenServiceIsDown(): void
	{
		$client = new MockClient([
			ApiClientFactory::response('cnb.json'),
			new Response(503, [], '<html>'),
		]);
		$tempDir = new TempDir(TEMP_DIR . '/' . uniqid('exchange', true));
		$ratingListCache = new RatingListCache(
			(new CacheLockingFactory($tempDir))->create(),
			new SourceDownload(ApiClientFactory::create($client)),
		);

		Assert::true($ratingListCache->rebuild(new CacheEntity()));
		Assert::false($ratingListCache->rebuild(new CacheEntity()));
		Assert::same(24.215, $ratingListCache->build(new CacheEntity())->get('EUR')->getRate());

		FileSystem::delete($tempDir->getDir());
	}

	public function testOldRatesAreReturnedUntilNewArePublished(): void
	{
		$rates = static fn (string $validFor, int $rate): Response => new Response(
			200,
			[],
			"{\"rates\":[{\"validFor\":\"$validFor\",\"order\":1,\"country\":\"EMU\",\"currency\":\"euro\",\"amount\":1,\"currencyCode\":\"EUR\",\"rate\":$rate}]}",
		);
		$today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Prague')))->format('Y-m-d');
		$client = new MockClient([
			$rates('2022-12-21', 24), // new rates are not published yet
			new Response(503, [], '<html>'),
			$rates('2022-12-21', 24),
			$rates($today, 25),
		]);
		$tempDir = new TempDir(TEMP_DIR . '/' . uniqid('exchange', true));
		$cache = (new CacheLockingFactory($tempDir))->create();
		$ratingListCache = new RatingListCache($cache, new SourceDownload(ApiClientFactory::create($client)));
		$cacheEntity = new CacheEntity(null, new Day(refresh: 'today 00:00:00')); // the time of refresh has passed

		foreach ([24.0, 24.0, 24.0, 25.0] as $expected) {
			Assert::same($expected, $ratingListCache->build($cacheEntity)->get('EUR')->getRate());
			Assert::same($expected, $ratingListCache->build($cacheEntity)->get('EUR')->getRate()); // from the cache
			$cache->delete($cacheEntity->cacheKeyTtl); // 30 minutes later
		}

		FileSystem::delete($tempDir->getDir());
	}

	/**
	 * @return array<array{?string}>
	 */
	protected function provideLostRatesAreDownloadedAgain(): array
	{
		return [
			[null], // e.g. evicted from the cache
			['foo'], // e.g. incompatible after an upgrade
		];
	}

	/**
	 * @dataProvider provideLostRatesAreDownloadedAgain
	 */
	public function testLostRatesAreDownloadedAgain(?string $stored): void
	{
		$client = new MockClient([
			ApiClientFactory::response('cnb.json'),
			ApiClientFactory::response('cnb.json'),
		]);
		$tempDir = new TempDir(TEMP_DIR . '/' . uniqid('exchange', true));
		$cache = (new CacheLockingFactory($tempDir))->create();
		$ratingListCache = new RatingListCache($cache, new SourceDownload(ApiClientFactory::create($client)));
		$cacheEntity = new CacheEntity(new DateTimeImmutable('2022-12-21'));

		$ratingListCache->build($cacheEntity);
		if ($stored === null) {
			$cache->delete($cacheEntity->cacheKeyAll);
		} else {
			$cache->set($cacheEntity->cacheKeyAll, $stored);
		}

		Assert::same(24.215, $ratingListCache->build($cacheEntity)->get('EUR')->getRate());
		// the third call is from the cache, the queue of responses is empty
		Assert::same(24.215, $ratingListCache->build($cacheEntity)->get('EUR')->getRate());

		FileSystem::delete($tempDir->getDir());
	}

	public function testCacheIsSharedByDifferentCurrencies(): void
	{
		$sourceDownload = new SourceDownload(ApiClientFactory::create(new MockClient(ApiClientFactory::response('cnb.json')))); // only one response
		$tempDir = new TempDir(TEMP_DIR . '/' . uniqid('exchange', true));
		$cache = (new CacheLockingFactory($tempDir))->create();

		$eur = (new RatingListCache($cache, $sourceDownload, ['EUR' => 0, 'CZK' => 1]))->build(new CacheEntity());
		$usd = (new RatingListCache($cache, $sourceDownload, ['USD' => 0]))->build(new CacheEntity());
		$all = (new RatingListCache($cache, $sourceDownload))->build(new CacheEntity());

		Assert::same(['CZK', 'EUR'], array_keys(iterator_to_array($eur)));
		Assert::same(['USD'], array_keys(iterator_to_array($usd)));
		Assert::same(['CZK', 'AUD', 'EUR', 'JPY', 'USD'], array_keys(iterator_to_array($all)));
		Assert::same('2022-12-21', $eur->getDate()->format('Y-m-d'));
		Assert::notNull($eur->getExpire());

		FileSystem::delete($tempDir->getDir());
	}

	private static function createSourceDownload(): MockInterface&SourceDownloadInterface
	{
		/** @var MockInterface&SourceDownloadInterface $source */
		$source = mock(SourceDownloadInterface::class);
		$source->makePartial();

		return $source;
	}

	private static function createCache(): MockInterface&CacheInterface
	{
		/** @var MockInterface&CacheInterface $cache */
		$cache = mock(CacheInterface::class);
		$cache->makePartial();

		return $cache;
	}

	private static function createCacheLocking(
		RatingList $ratingList,
		?CacheInterface $cache = null,
		int $ttl = 5000,
		?Closure $load = null,
	): MockInterface&CacheLocking
	{
		$cache ??= self::createCache();

		$load ??= static function (string $key, Closure $callback) use ($cache, $ttl) {
			$dependency = new Dependency();
			$callback($dependency, $cache);
			self::assertTtl($ttl, $dependency->ttl);

			return true;
		};

		/** @var CacheLocking&MockInterface $cacheLocking */
		$cacheLocking = mock(CacheLocking::class)
			->makePartial();
		$cacheLocking->shouldReceive('set')
			->with('h4kuna.Exchange.Driver.Cnb.Day.all.v8', $ratingList);

		$cacheLocking->shouldReceive('load')
			->withArgs($load);

		return $cacheLocking;
	}

	/**
	 * The clock may move to the next second during the test.
	 */
	private static function assertTtl(
		int $expected,
		mixed $actual,
	): void
	{
		Assert::true(
			is_int($actual) && $actual <= $expected && $actual >= $expected - 5,
			"TTL should be {$expected} or up to 5 seconds less.",
		);
	}

	private static function createRatingList(): RatingList
	{
		return new RatingList(new DateTimeImmutable(), null, new DateTime('+5000 seconds'), [
			'CZK' => new Property(1, 1, 'CZK'),
			'EUR' => new Property(1, 26, 'EUR'),
			'USD' => new Property(10, 130, 'USD'),
		]);
	}

}

(new RatingListCacheTest())->run();
