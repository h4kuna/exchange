<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\Cnb;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;

/**
 * @implements CreatableFromArray<RateData>
 *
 * @phpstan-type RateData array{validFor?: string, order?: int, country?: string, currency?: string, amount?: int, currencyCode?: string, rate?: float|int}
 */
final readonly class Rate implements CreatableFromArray
{

	private function __construct(
		public string $validFor,
		public int $order,
		public string $country,
		public string $currency,
		public int $amount,
		public string $currencyCode,
		public float $rate,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	public static function createFromArray(array $data): static
	{
		return new self(
			$data['validFor'] ?? throw ServerResponseException::forInvalidValue('validFor'),
			$data['order'] ?? 0,
			$data['country'] ?? '',
			$data['currency'] ?? '',
			$data['amount'] ?? throw ServerResponseException::forInvalidValue('amount'),
			$data['currencyCode'] ?? throw ServerResponseException::forInvalidValue('currencyCode'),
			$data['rate'] ?? throw ServerResponseException::forInvalidValue('rate'),
		);
	}

}
