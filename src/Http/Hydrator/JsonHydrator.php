<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Http\Hydrator;

final class JsonHydrator extends ModelHydrator
{

	protected function toJson(string $body): string
	{
		return $body;
	}

}
