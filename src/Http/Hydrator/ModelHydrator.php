<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Http\Hydrator;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;
use LogicException;
use Nette\Utils\Json;
use Nette\Utils\JsonException;
use Psr\Http\Message\ResponseInterface;
use TypeError;
use function is_array;
use function is_subclass_of;
use function sprintf;
use const JSON_OBJECT_AS_ARRAY;

abstract class ModelHydrator implements Hydrator
{

	public function hydrate(
		ResponseInterface $response,
		string $class,
	): object
	{
		if (is_subclass_of($class, CreatableFromArray::class) === false) {
			throw new LogicException(sprintf('Class %s must implement %s.', $class, CreatableFromArray::class));
		}

		try {
			$data = Json::decode($this->toJson((string) $response->getBody()), JSON_OBJECT_AS_ARRAY);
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

	/**
	 * @throws JsonException
	 * @throws ServerResponseException
	 */
	abstract protected function toJson(string $body): string;

}
