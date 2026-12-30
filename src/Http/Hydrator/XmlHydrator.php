<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Http\Hydrator;

use h4kuna\Exchange\Exceptions\LogicException;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;
use Nette\Utils\Json;
use Nette\Utils\JsonException;
use Override;
use Psr\Http\Message\ResponseInterface;
use TypeError;
use function is_array;
use function is_subclass_of;
use function simplexml_load_string;
use function sprintf;
use const JSON_OBJECT_AS_ARRAY;

/**
 * Attributes are available under the key "@attributes", an empty element is an empty array.
 */
final class XmlHydrator implements Hydrator
{

	#[Override]
	public function hydrate(
		ResponseInterface $response,
		string $class,
	): object
	{
		if (is_subclass_of($class, CreatableFromArray::class) === false) {
			throw new LogicException(sprintf('Class %s must implement %s.', $class, CreatableFromArray::class));
		}

		$xml = @simplexml_load_string((string) $response->getBody());
		if ($xml === false) {
			throw ServerResponseException::forBrokenXml();
		}

		try {
			$data = Json::decode(Json::encode($xml), JSON_OBJECT_AS_ARRAY);
		} catch (JsonException $e) {
			throw ServerResponseException::fromException($e);
		}

		if (is_array($data) === false) {
			throw ServerResponseException::forUnexpectedType($data);
		}

		try {
			return $class::createFromArray($data);
		} catch (TypeError $e) { // the service returned a value of another type than documented
			throw ServerResponseException::fromException($e);
		}
	}

}
