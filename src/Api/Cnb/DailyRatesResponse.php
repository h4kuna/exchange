<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\Cnb;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;
use function array_map;

/**
 * @implements CreatableFromArray<array{rates?: list<RateData>}>
 *
 * @phpstan-import-type RateData from Rate
 */
final readonly class DailyRatesResponse implements CreatableFromArray
{

	/**
	 * @param string $validFor Y-m-d, may be older than the requested date
	 * @param non-empty-list<Rate> $rates
	 */
	private function __construct(
		public string $validFor,
		public array $rates,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	public static function createFromArray(array $data): static
	{
		$rates = $data['rates'] ?? [];
		if ($rates === []) { // a date without rates is sent with status 200
			throw ServerResponseException::forMissingRates();
		}

		$rates = array_map(static fn (array $rate): Rate => Rate::createFromArray($rate), $rates);

		return new self($rates[0]->validFor, $rates);
	}

}
