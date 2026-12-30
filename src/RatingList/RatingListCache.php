<?php declare(strict_types = 1);

namespace h4kuna\Exchange\RatingList;

use h4kuna\CriticalCache\Exceptions\LockFailedException;
use h4kuna\CriticalCache\PSR16\CacheLocking;
use h4kuna\CriticalCache\Utils\Dependency;
use h4kuna\Exchange\Download\SourceDownloadInterface;
use h4kuna\Exchange\Exceptions\InvalidStateException;
use h4kuna\Exchange\Utils;
use Nette\Utils\DateTime;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\SimpleCache\CacheInterface;
use function array_intersect_key;
use function iterator_to_array;
use function sprintf;
use const DATE_RFC3339;

final class RatingListCache
{

	public int $floatTtl = Utils::CacheMinutes - DateTime::MINUTE; // 29 minutes


	/**
	 * @param array<string, int> $allowedCurrencies currency code is key, empty array allows all
	 */
	public function __construct(
		private CacheLocking $cache,
		private SourceDownloadInterface $sourceDownload,
		private array $allowedCurrencies = [],
	)
	{
	}

	/**
	 * @throws ClientExceptionInterface
	 * @throws InvalidStateException
	 * @throws LockFailedException
	 */
	public function build(CacheEntity $cacheEntity): RatingListInterface
	{
		$ratingList = $this->load($cacheEntity);
		if ($ratingList === null) {
			// the rates were lost, but their expiration is still stored
			$this->cache->delete($cacheEntity->cacheKeyTtl);
			$ratingList = $this->load($cacheEntity) ?? throw new InvalidStateException('Cache is broken.');
		}

		return $this->filter($ratingList);
	}

	/**
	 * The cache may be shared by more instances, that is why all currencies are stored.
	 */
	private function filter(RatingListInterface $ratingList): RatingListInterface
	{
		if ($this->allowedCurrencies === []) {
			return $ratingList;
		}

		$properties = array_intersect_key(iterator_to_array($ratingList), $this->allowedCurrencies);

		return new RatingList($ratingList->getDate(), $ratingList->getRequest(), $ratingList->getExpire(), $properties);
	}

	/**
	 * @throws ClientExceptionInterface
	 * @throws InvalidStateException
	 * @throws LockFailedException
	 */
	private function load(CacheEntity $cacheEntity): ?RatingListInterface
	{
		$ratingList = null;

		$this->cache->load($cacheEntity->cacheKeyTtl, function (
			Dependency $dependency,
			CacheInterface $cache,
		) use (
			$cacheEntity,
			&$ratingList,
): string {
			[$ratingList, $ttl] = $this->buildCache($cacheEntity, $cache);
			$dependency->ttl = $ttl;

			return self::toDate($ratingList);
		});

		$ratingList ??= $this->cache->get($cacheEntity->cacheKeyAll);
		if ($ratingList instanceof RatingListInterface) {
			return $ratingList;
		}

		return null;
	}

	/**
	 * @return array{RatingListInterface, ?int}
	 *
	 * @throws ClientExceptionInterface
	 * @throws InvalidStateException
	 */
	private function buildCache(
		CacheEntity $cacheEntity,
		CacheInterface $cache,
	): array
	{
		try {
			$ratingList = $this->sourceDownload->execute($cacheEntity->source, $cacheEntity->date);
		} catch (ClientExceptionInterface $e) {
			$ratingList = $cache->get($cacheEntity->cacheKeyAll);
			if (($ratingList instanceof RatingListInterface) === false) {
				throw $e;
			}
			$ratingList->getExpire()?->modify(sprintf('now, +%s seconds', Utils::CacheMinutes));
		}

		$ttl = $ratingList->getExpire() === null ? null : Utils::countTTL($ratingList->getExpire(), $this->floatTtl);
		$this->cache->set($cacheEntity->cacheKeyAll, $ratingList);

		return [$ratingList, $ttl];
	}

	/**
	 * @throws ClientExceptionInterface
	 * @throws InvalidStateException
	 * @throws LockFailedException
	 */
	public function rebuild(CacheEntity $cacheEntity): bool
	{
		$oldValue = $this->cache->get($cacheEntity->cacheKeyTtl);
		[$ratingList, $ttl] = $this->buildCache($cacheEntity, $this->cache);
		$value = self::toDate($ratingList);
		$this->cache->set($cacheEntity->cacheKeyTtl, $value, $ttl);

		return $oldValue !== $value;
	}

	private static function toDate(RatingListInterface $ratingList): string
	{
		return $ratingList->getDate()->format(DATE_RFC3339);
	}

}
