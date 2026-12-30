<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Driver\RB;

use h4kuna\Exchange\Api\RB\Rate;
use Override;

final class DayBuy extends Day
{

	#[Override]
	protected function rate(Rate $rate): float
	{
		return $rate->buy;
	}

}
