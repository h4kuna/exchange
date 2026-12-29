<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Download;

use DateTime;
use DateTimeInterface;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\CurrencyInterface;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\RatingList\RatingList;
use h4kuna\Exchange\RatingList\RatingListInterface;
use h4kuna\Exchange\Utils;
use function array_key_exists;
use function sprintf;

final class SourceDownload implements SourceDownloadInterface
{

	/**
	 * @param array<string, int> $allowedCurrencies
	 */
	public function __construct(
		private ApiClient $apiClient,
		private array $allowedCurrencies = [],
	)
	{
	}

	public function execute(
		Source $sourceExchange,
		?DateTimeInterface $date,
	): RatingListInterface
	{
		$date = Utils::toImmutable($date, $sourceExchange->getTimeZone());
		$sourceData = $sourceExchange->download($this->apiClient, $date);

		$expire = null;
		if ($date === null) {
			$expire = new DateTime($sourceData->refresh . sprintf(', +%s seconds', Utils::CacheMinutes), $sourceExchange->getTimeZone());
		}

		$properties = [];
		foreach ($sourceData->properties as $property) {
			if ($this->isUsable($property)) {
				$properties[$property->getCode()] = $property;
			}
		}

		return new RatingList($sourceData->date, $date, $expire, $properties);
	}

	private function isUsable(CurrencyInterface $property): bool
	{
		if ($property->getRate() === 0.0) {
			return false;
		}

		if ($this->allowedCurrencies === []) {
			return true;
		}

		return array_key_exists($property->getCode(), $this->allowedCurrencies);
	}

}
