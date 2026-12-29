<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Http;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\Hydrator\Hydrator;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use function http_build_query;

abstract class HttpApiEndpoint
{

	public function __construct(
		private readonly ClientInterface $httpClient,
		protected readonly Hydrator $hydrator,
		private readonly RequestFactoryInterface $requestFactory,
	)
	{
	}

	/**
	 * @param array<string, string> $query
	 * @param class-string<T> $class
	 * @return T
	 *
	 * @template T of object
	 *
	 * @throws ServerResponseException
	 */
	protected function get(
		string $url,
		array $query,
		string $class,
	): object
	{
		if ($query !== []) {
			$url .= '?' . http_build_query($query);
		}

		$request = $this->requestFactory->createRequest('GET', $url)
			->withHeader('X-Powered-By', 'h4kuna/exchange');

		try {
			$response = $this->httpClient->sendRequest($request);
		} catch (ClientExceptionInterface $e) {
			throw ServerResponseException::fromException($e);
		}

		if ($response->getStatusCode() !== 200) {
			throw $this->createError($response);
		}

		return $this->hydrator->hydrate($response, $class);
	}

	protected function createError(ResponseInterface $response): ServerResponseException
	{
		return ServerResponseException::forStatusCode($response->getStatusCode());
	}

}
