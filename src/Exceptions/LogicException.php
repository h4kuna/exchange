<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Exceptions;

use LogicException as CoreLogicException;
use Throwable;

final class LogicException extends CoreLogicException
{

	public function __construct(
		string $message,
		?Throwable $previous = null,
	)
	{
		parent::__construct($message, (int) $previous?->getCode(), $previous);
	}

}
