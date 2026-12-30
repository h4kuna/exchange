<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Driver\Ecb;

use DateTimeInterface;
use DateTimeZone;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\Download\SourceData;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\Exceptions\InvalidStateException;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Utils;
use Override;

class Day implements Source
{

	private DateTimeZone $timeZone;


	public function __construct(
		string|DateTimeZone $timeZone = 'Europe/Berlin',
		private string $refresh = 'today 16:00:00',
	)
	{
		$this->timeZone = Utils::createTimeZone($timeZone);
	}

	#[Override]
	public function getTimeZone(): DateTimeZone
	{
		return $this->timeZone;
	}

	/**
	 * @throws InvalidStateException
	 * @throws ServerResponseException
	 */
	#[Override]
	public function download(
		ApiClient $apiClient,
		?DateTimeInterface $date,
	): SourceData
	{
		if ($date !== null) {
			throw new InvalidStateException('Ecb does not support history.');
		}

		$response = $apiClient->ecb()->daily();

		$properties = [];
		foreach ($response->rates as $rate) {
			$properties[] = new Property(1, 1 / $rate->rate, $rate->currency);
		}

		// EUR is not in the response
		$properties[] = new Property(1, 1.0, 'EUR');

		$validFor = Utils::createFromFormat('!Y-m-d', $response->time, $this->timeZone);

		return new SourceData($validFor, Utils::nextRefresh($validFor, $this->refresh, $this->timeZone), $properties);
	}

}
