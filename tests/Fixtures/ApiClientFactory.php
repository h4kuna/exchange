<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Fixtures;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Http\Hydrator\JsonHydrator;
use h4kuna\Exchange\Http\Hydrator\XmlHydrator;
use Psr\Http\Client\ClientInterface;
use function file_get_contents;

final class ApiClientFactory
{

	public static function create(ClientInterface $client): ApiClient
	{
		return new ApiClient($client, new HttpFactory(), new JsonHydrator(), new XmlHydrator());
	}

	public static function response(string $file): Response
	{
		return new Response(200, [], (string) file_get_contents(__DIR__ . "/$file"));
	}

}
