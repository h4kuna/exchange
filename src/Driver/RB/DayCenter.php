<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Driver\RB;

use h4kuna\Exchange\Api\RB\Rate;

final class DayCenter extends Day
{

	protected function rate(Rate $rate): float
	{
		return $rate->center;
	}

}
