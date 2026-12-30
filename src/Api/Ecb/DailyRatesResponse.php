<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\Ecb;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;
use Override;
use function array_map;

/**
 * @implements CreatableFromArray<array{Cube?: array{Cube?: array{'@attributes'?: array{time?: string}, Cube?: list<RateData>}}}>
 *
 * @phpstan-import-type RateData from Rate
 */
final readonly class DailyRatesResponse implements CreatableFromArray
{

	/**
	 * @param string $time Y-m-d
	 * @param non-empty-list<Rate> $rates
	 */
	private function __construct(
		public string $time,
		public array $rates,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	#[Override]
	public static function createFromArray(array $data): static
	{
		$day = $data['Cube']['Cube'] ?? [];
		$rates = $day['Cube'] ?? [];
		if ($rates === []) {
			throw ServerResponseException::forMissingRates();
		}

		return new self(
			$day['@attributes']['time'] ?? throw ServerResponseException::forInvalidValue('time'),
			array_map(static fn (array $rate): Rate => Rate::createFromArray($rate), $rates),
		);
	}

}
