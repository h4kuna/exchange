<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Driver;

use DateTimeInterface;
use DateTimeZone;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Download\SourceData;
use h4kuna\Exchange\Exceptions\InvalidStateException;
use Psr\Http\Client\ClientExceptionInterface;

interface Source
{

	public function getTimeZone(): DateTimeZone;

	/**
	 * @param ?DateTimeInterface $date null is for the current rates
	 *
	 * @throws ClientExceptionInterface the last stored rates are used, if they exist
	 * @throws InvalidStateException the source does not support history
	 */
	public function download(
		ApiClient $apiClient,
		?DateTimeInterface $date,
	): SourceData;

}
