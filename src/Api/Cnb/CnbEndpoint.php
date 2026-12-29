<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\Cnb;

use DateTimeInterface;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\HttpApiEndpoint;
use h4kuna\Exchange\Utils;
use Psr\Http\Message\ResponseInterface;

/**
 * @see https://api.cnb.cz/cnbapi/swagger-ui.html
 */
final class CnbEndpoint extends HttpApiEndpoint
{

	public static string $url = 'https://api.cnb.cz/cnbapi';

	/**
	 * @param ?DateTimeInterface $date null is for the last known rates
	 *
	 * @throws ServerResponseException
	 */
	public function daily(?DateTimeInterface $date): DailyRatesResponse
	{
		$query = [];
		if ($date !== null) {
			$query['date'] = $date->format(Utils::DateFormat);
		}

		return $this->get(self::$url . '/exrates/daily', $query, DailyRatesResponse::class);
	}

	protected function createError(ResponseInterface $response): ServerResponseException
	{
		try {
			$error = $this->hydrator->hydrate($response, ErrorResponse::class);
		} catch (ServerResponseException $e) { // e.g. HTML page of a proxy
			return parent::createError($response);
		}

		return ServerResponseException::forServiceError($error->errorCode, $error->description, $response->getStatusCode());
	}

}
