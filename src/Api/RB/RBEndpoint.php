<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\RB;

use DateTimeInterface;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\HttpApiEndpoint;
use h4kuna\Exchange\Utils;

final class RBEndpoint extends HttpApiEndpoint
{

	public static string $url = 'https://www.rb.cz/frontend-controller/backend-data/currency/listDataXml';

	/**
	 * @param ?DateTimeInterface $date null is for the last known rates
	 *
	 * @throws ServerResponseException
	 */
	public function rates(?DateTimeInterface $date): RatesResponse
	{
		$query = [];
		if ($date !== null) {
			$query = [
				'filtered' => 'true',
				'date' => $date->format(Utils::DateFormat),
			];
		}

		return $this->get(self::$url, $query, RatesResponse::class);
	}

}
