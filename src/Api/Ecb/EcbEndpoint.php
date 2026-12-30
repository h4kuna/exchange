<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\Ecb;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\HttpApiEndpoint;

/**
 * @see https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/
 */
final class EcbEndpoint extends HttpApiEndpoint
{

	public static string $url = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';

	/**
	 * @throws ServerResponseException
	 */
	public function daily(): DailyRatesResponse
	{
		return $this->get(self::$url, [], DailyRatesResponse::class);
	}

}
