<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Download;

use DateTimeImmutable;
use h4kuna\Exchange\CurrencyInterface;

final readonly class SourceData
{

	/**
	 * @param list<CurrencyInterface> $properties
	 */
	public function __construct(
		public DateTimeImmutable $date,
		public string $refresh,
		public array $properties,
	)
	{
	}

}
