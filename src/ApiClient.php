<?php declare(strict_types = 1);

namespace h4kuna\Exchange;

use h4kuna\Exchange\Api\Cnb\CnbEndpoint;
use h4kuna\Exchange\Api\Ecb\EcbEndpoint;
use h4kuna\Exchange\Api\RB\RBEndpoint;
use h4kuna\Exchange\Http\Hydrator\Hydrator;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

final readonly class ApiClient
{

	public function __construct(
		private ClientInterface $httpClient,
		private RequestFactoryInterface $requestFactory,
		private Hydrator $jsonHydrator,
		private Hydrator $xmlHydrator,
	)
	{
	}

	public function cnb(): CnbEndpoint
	{
		return new CnbEndpoint($this->httpClient, $this->jsonHydrator, $this->requestFactory);
	}

	public function ecb(): EcbEndpoint
	{
		return new EcbEndpoint($this->httpClient, $this->xmlHydrator, $this->requestFactory);
	}

	public function rb(): RBEndpoint
	{
		return new RBEndpoint($this->httpClient, $this->xmlHydrator, $this->requestFactory);
	}

}
