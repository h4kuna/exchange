<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Download;

use DateTime;
use DateTimeInterface;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Driver\Source;
use h4kuna\Exchange\RatingList\RatingList;
use h4kuna\Exchange\RatingList\RatingListInterface;
use h4kuna\Exchange\Utils;
use Override;
use function sprintf;

final class SourceDownload implements SourceDownloadInterface
{

	public function __construct(
		private ApiClient $apiClient,
	)
	{
	}

	#[Override]
	public function execute(
		Source $sourceExchange,
		?DateTimeInterface $date,
	): RatingListInterface
	{
		$date = Utils::toImmutable($date, $sourceExchange->getTimeZone());
		$sourceData = $sourceExchange->download($this->apiClient, $date);

		$expire = null;
		if ($date === null) {
			$expire = DateTime::createFromImmutable(
				Utils::createDateTime($sourceData->refresh . sprintf(', +%s seconds', Utils::CacheMinutes), $sourceExchange->getTimeZone()),
			);
		}

		$properties = [];
		foreach ($sourceData->properties as $property) {
			if ($property->getRate() !== 0.0) {
				$properties[$property->getCode()] = $property;
			}
		}

		return new RatingList($sourceData->date, $date, $expire, $properties);
	}

}
