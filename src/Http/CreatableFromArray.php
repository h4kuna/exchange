<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Http;

use h4kuna\Exchange\Exceptions\ServerResponseException;
use TypeError;

/**
 * @template TData of array<mixed>
 */
interface CreatableFromArray
{

	/**
	 * @param TData $data
	 *
	 * @throws ServerResponseException
	 * @throws TypeError a value of another type than documented
	 */
	public static function createFromArray(array $data): static;

}
