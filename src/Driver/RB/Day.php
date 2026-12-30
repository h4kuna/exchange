<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Driver\RB;

use DateTimeInterface;
use DateTimeZone;
use h4kuna\Exchange\Api\RB\Rate;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Currency\Property;
use h4kuna\Exchange\Download\SourceData;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Utils;
use Override;
use const DATE_RFC3339_EXTENDED;

abstract class Day implements Source
{

	private DateTimeZone $timeZone;


	public function __construct(
		string|DateTimeZone $timeZone = 'Europe/Prague',
		private string $refresh = 'midnight',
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
	 * @throws ServerResponseException
	 */
	#[Override]
	public function download(
		ApiClient $apiClient,
		?DateTimeInterface $date,
	): SourceData
	{
		$response = $apiClient->rb()->rates($date);

		$properties = [];
		foreach ($response->rates as $rate) {
			$properties[] = new Property($rate->unitsFrom, $this->rate($rate), $rate->currencyFrom);
		}

		// CZK is not in the response
		$properties[] = new Property(1, 1.0, 'CZK');

		return new SourceData(
			Utils::createFromFormat(DATE_RFC3339_EXTENDED, $response->effectiveDateFrom, $this->timeZone),
			$this->refresh,
			$properties,
		);
	}

	abstract protected function rate(Rate $rate): float;

}
