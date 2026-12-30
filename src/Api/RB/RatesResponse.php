<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\RB;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;
use Override;
use function array_key_exists;
use function array_map;

/**
 * @implements CreatableFromArray<array{exchangeRateList?: RateList|array{0: RateList}}>
 *
 * @phpstan-import-type RateData from Rate
 * @phpstan-type RateList array{effectiveDateFrom?: string, exchangeRates?: array{exchangeRate?: list<RateData>}}
 */
final readonly class RatesResponse implements CreatableFromArray
{

	/**
	 * @param string $effectiveDateFrom RFC 3339 with milliseconds
	 * @param non-empty-list<Rate> $rates
	 */
	private function __construct(
		public string $effectiveDateFrom,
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
		$list = self::newestList($data['exchangeRateList'] ?? []);
		$rates = $list['exchangeRates']['exchangeRate'] ?? [];
		if ($rates === []) { // a date without rates is sent with status 200
			throw ServerResponseException::forMissingRates();
		}

		return new self(
			$list['effectiveDateFrom'] ?? throw ServerResponseException::forInvalidValue('effectiveDateFrom'),
			array_map(static fn (array $rate): Rate => Rate::createFromArray($rate), $rates),
		);
	}

	/**
	 * The bank may issue more lists per day, the newest is first.
	 *
	 * @param RateList|array{0: RateList} $lists
	 * @return RateList
	 */
	private static function newestList(array $lists): array
	{
		if (array_key_exists(0, $lists)) {
			return $lists[0];
		}

		return $lists;
	}

}
