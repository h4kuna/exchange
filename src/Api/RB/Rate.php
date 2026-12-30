<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\RB;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;
use Override;
use function is_string;

/**
 * @implements CreatableFromArray<RateData>
 *
 * @phpstan-type RateData array{currencyFrom?: string, unitsFrom?: string, exchangeRateBuy?: string|array{}, exchangeRateCenter?: string|array{}, exchangeRateSell?: string|array{}}
 */
final readonly class Rate implements CreatableFromArray
{

	/**
	 * A rate which the bank does not offer is 0.0.
	 */
	private function __construct(
		public string $currencyFrom,
		public int $unitsFrom,
		public float $buy,
		public float $center,
		public float $sell,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	#[Override]
	public static function createFromArray(array $data): static
	{
		return new self(
			$data['currencyFrom'] ?? throw ServerResponseException::forInvalidValue('currencyFrom'),
			(int) ($data['unitsFrom'] ?? throw ServerResponseException::forInvalidValue('unitsFrom')),
			self::toFloat($data['exchangeRateBuy'] ?? null),
			self::toFloat($data['exchangeRateCenter'] ?? null),
			self::toFloat($data['exchangeRateSell'] ?? null),
		);
	}

	private static function toFloat(mixed $value): float
	{
		if (is_string($value)) {
			return (float) $value;
		}

		return 0.0;
	}

}
