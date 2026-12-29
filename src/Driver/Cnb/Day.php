<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Driver\Cnb;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Download\SourceData;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Utils;

class Day implements Source
{

	private DateTimeZone $timeZone;


	public function __construct(
		string|DateTimeZone $timeZone = 'Europe/Prague',
		private string $refresh = 'today 14:30:00',
	)
	{
		$this->timeZone = Utils::createTimeZone($timeZone);
	}

	public function getTimeZone(): DateTimeZone
	{
		return $this->timeZone;
	}

	/**
	 * @throws ServerResponseException
	 */
	public function download(
		ApiClient $apiClient,
		?DateTimeInterface $date,
	): SourceData
	{
		$response = $apiClient->cnb()->daily($date);

		// CZK is not in the response
		$properties = [new Property(1, 1.0, 'CZK', 'Česká Republika', 'koruna')];
		foreach ($response->rates as $rate) {
			$properties[] = new Property($rate->amount, $rate->rate, $rate->currencyCode, $rate->country, $rate->currency);
		}

		$validFor = Utils::createFromFormat('!Y-m-d', $response->validFor, $this->timeZone);

		return new SourceData($validFor, $this->nextRefresh($date, $validFor), $properties);
	}

	/**
	 * CNB may publish the rates later than expected, old rates must not be stored until the next day.
	 */
	private function nextRefresh(
		?DateTimeInterface $date,
		DateTimeImmutable $validFor,
	): string
	{
		if ($date !== null) {
			return $this->refresh;
		}

		if (Utils::isLate($validFor, new DateTimeImmutable($this->refresh, $this->timeZone), Utils::now($this->timeZone))) {
			return 'now';
		}

		return $this->refresh;
	}

}
