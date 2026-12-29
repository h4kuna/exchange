<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Http\Hydrator;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use Nette\Utils\Json;
use function simplexml_load_string;

/**
 * Attributes are available under the key "@attributes", an empty element is an empty array.
 */
final class XmlHydrator extends ModelHydrator
{

	protected function toJson(string $body): string
	{
		$xml = @simplexml_load_string($body);
		if ($xml === false) {
			throw ServerResponseException::forBrokenXml();
		}

		return Json::encode($xml);
	}

}
