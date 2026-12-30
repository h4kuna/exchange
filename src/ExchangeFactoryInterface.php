<?php declare(strict_types = 1);

namespace h4kuna\Exchange;

use h4kuna\CriticalCache\Exceptions\LockFailedException;
use h4kuna\Exchange\Exceptions\InvalidStateException;
use h4kuna\Exchange\Exceptions\UnknownCurrencyException;
use h4kuna\Exchange\RatingList\CacheEntity;
use Psr\Http\Client\ClientExceptionInterface;

interface ExchangeFactoryInterface
{

	/**
	 * @throws ClientExceptionInterface no rates are stored yet and the bank does not respond
	 * @throws InvalidStateException the source does not support history
	 * @throws LockFailedException the storage of locks does not work
	 * @throws UnknownCurrencyException
	 */
	public function create(
		?string $from = null,
		?string $to = null,
		?CacheEntity $cacheEntity = null,
	): Exchange;

}
