<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\Ecb;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;
use Override;

/**
 * @implements CreatableFromArray<RateData>
 *
 * @phpstan-type RateData array{'@attributes'?: array{currency?: string, rate?: string}}
 */
final readonly class Rate implements CreatableFromArray
{

	/**
	 * @param float $rate how many units of the currency is 1 EUR
	 */
	private function __construct(
		public string $currency,
		public float $rate,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	#[Override]
	public static function createFromArray(array $data): static
	{
		$rate = (float) ($data['@attributes']['rate'] ?? 0);
		if ($rate <= 0.0) {
			throw ServerResponseException::forInvalidValue('rate');
		}

		return new self(
			$data['@attributes']['currency'] ?? throw ServerResponseException::forInvalidValue('currency'),
			$rate,
		);
	}

}
