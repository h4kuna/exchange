<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Api\Cnb;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Http\CreatableFromArray;

/**
 * @implements CreatableFromArray<array{errorCode?: string, description?: string}>
 */
final readonly class ErrorResponse implements CreatableFromArray
{

	private function __construct(
		public string $errorCode,
		public string $description,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	public static function createFromArray(array $data): static
	{
		return new self(
			$data['errorCode'] ?? throw ServerResponseException::forInvalidValue('errorCode'),
			$data['description'] ?? '',
		);
	}

}
