<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Download;

use DateTimeInterface;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\Exceptions\InvalidStateException;
use h4kuna\Exchange\RatingList\RatingListInterface;
use Psr\Http\Client\ClientExceptionInterface;

interface SourceDownloadInterface
{

	/**
	 * @throws ClientExceptionInterface
	 * @throws InvalidStateException the source does not support history
	 */
	public function execute(
		Source $sourceExchange,
		?DateTimeInterface $date,
	): RatingListInterface;

}
