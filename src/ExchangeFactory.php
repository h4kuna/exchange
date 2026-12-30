<?php declare(strict_types = 1);

namespace h4kuna\Exchange;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use h4kuna\CriticalCache\Exceptions\LockFailedException;
use h4kuna\CriticalCache\Exceptions\MissingDependencyException as CacheMissingDependencyException;
use h4kuna\CriticalCache\PSR16\CacheLockingFactoryInterface;
use h4kuna\CriticalCache\PSR16\Locking\CacheLockingFactory;
use h4kuna\Dir\Dir;
use h4kuna\Dir\Exceptions\IOException;
use h4kuna\Exchange\Download\SourceDownload;
use h4kuna\Exchange\Exceptions\InvalidStateException;
use h4kuna\Exchange\Exceptions\MissingDependencyException;
use h4kuna\Exchange\Exceptions\UnknownCurrencyException;
use h4kuna\Exchange\Http\Hydrator\XmlHydrator;
use h4kuna\Exchange\RatingList\CacheEntity;
use h4kuna\Exchange\RatingList\RatingListCache;
use Override;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

final class ExchangeFactory implements ExchangeFactoryInterface
{

	/**
	 * Timeouts in seconds for the built-in Guzzle client only.
	 *
	 * @internal
	 */
	public const array GuzzleOptions = [
		'timeout' => 15.0,
		'connect_timeout' => 5.0,
	];

	private RatingListCache $ratingListCache;

	private CacheEntity $cacheEntity;


	/**
	 * @param array<string> $allowedCurrencies
	 *
	 * @throws CacheMissingDependencyException
	 * @throws IOException
	 * @throws LockFailedException
	 * @throws MissingDependencyException
	 */
	public function __construct(
		private string $from = 'CZK',
		private ?string $to = null,
		?RatingListCache $ratingListCache = null,
		array $allowedCurrencies = [],
		?ClientInterface $client = null,
		?RequestFactoryInterface $requestFactory = null,
		?CacheEntity $cacheEntity = null,
		string|Dir|CacheLockingFactoryInterface $tempDir = 'exchange',
	)
	{
		$this->cacheEntity = $cacheEntity ?? new CacheEntity();
		$this->ratingListCache = $ratingListCache ?? self::createRatingListCache(Utils::transformCurrencies($allowedCurrencies), $client, $requestFactory, $tempDir);
	}

	/**
	 * @param array<string, int> $allowedCurrencies
	 *
	 * @throws CacheMissingDependencyException
	 * @throws IOException
	 * @throws LockFailedException
	 * @throws MissingDependencyException
	 */
	private static function createRatingListCache(
		array $allowedCurrencies,
		?ClientInterface $client,
		?RequestFactoryInterface $requestFactory,
		string|Dir|CacheLockingFactoryInterface $tempDir,
	): RatingListCache
	{
		$cacheLockingFactory = $tempDir instanceof CacheLockingFactoryInterface
			? $tempDir
			: self::createCacheFactory($tempDir);

		return new RatingListCache(
			$cacheLockingFactory->create(),
			new SourceDownload(
				new ApiClient(
					$client ?? self::createClient(),
					$requestFactory ?? self::createRequestFactory(),
					new XmlHydrator(),
				),
			),
			$allowedCurrencies,
		);
	}

	/**
	 * @throws ClientExceptionInterface no rates are stored yet and the bank does not respond
	 * @throws InvalidStateException the source does not support history
	 * @throws LockFailedException the storage of locks does not work
	 * @throws UnknownCurrencyException
	 */
	#[Override]
	public function create(
		?string $from = null,
		?string $to = null,
		?CacheEntity $cacheEntity = null,
	): Exchange
	{
		return new Exchange(
			$from ?? $this->from,
			$this->ratingListCache->build($cacheEntity ?? $this->cacheEntity),
			$to ?? $this->to,
		);
	}

	/**
	 * Downloads new rates to the cache, use it in cron.
	 *
	 * @return bool true if the rates are for another day than the stored ones
	 *
	 * @throws ClientExceptionInterface
	 * @throws InvalidStateException the source does not support history
	 * @throws LockFailedException the storage of locks does not work
	 */
	public function rebuild(?CacheEntity $cacheEntity = null): bool
	{
		return $this->ratingListCache->rebuild($cacheEntity ?? $this->cacheEntity);
	}

	/**
	 * @throws CacheMissingDependencyException
	 * @throws IOException
	 * @throws LockFailedException
	 */
	private static function createCacheFactory(string|Dir $tempDir): CacheLockingFactoryInterface
	{
		return new CacheLockingFactory($tempDir);
	}

	/**
	 * @throws MissingDependencyException
	 */
	private static function createClient(): ClientInterface
	{
		MissingDependencyException::guzzleClient();
		return new Client(self::GuzzleOptions);
	}

	/**
	 * @throws MissingDependencyException
	 */
	private static function createRequestFactory(): RequestFactoryInterface
	{
		MissingDependencyException::guzzleFactory();
		return new HttpFactory();
	}

}
