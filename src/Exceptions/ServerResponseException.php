<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Exceptions;

use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;
use Throwable;
use function get_debug_type;
use function sprintf;

/**
 * RatingListCache returns the last stored rates for any ClientExceptionInterface.
 */
final class ServerResponseException extends RuntimeException implements ClientExceptionInterface
{

	private function __construct(
		string $message,
		int $code,
		?Throwable $previous,
	)
	{
		parent::__construct($message, $code, $previous);
	}

	public static function fromException(Throwable $exception): self
	{
		return new self($exception->getMessage(), (int) $exception->getCode(), $exception);
	}

	public static function forStatusCode(int $statusCode): self
	{
		return new self(sprintf('The service responded with HTTP status %d.', $statusCode), $statusCode, null);
	}

	public static function forServiceError(
		string $error,
		string $description,
		int $statusCode,
	): self
	{
		return new self("$error: $description", $statusCode, null);
	}

	public static function forBrokenXml(): self
	{
		return new self('The response is not a valid XML.', 0, null);
	}

	public static function forUnexpectedType(mixed $data): self
	{
		return new self(sprintf('Expected object in response, got %s.', get_debug_type($data)), 0, null);
	}

	public static function forMissingRates(): self
	{
		return new self('The response does not contain any exchange rates.', 0, null);
	}

	public static function forInvalidValue(string $name): self
	{
		return new self(sprintf('The response contains missing or invalid value "%s".', $name), 0, null);
	}

	public static function forInvalidDate(
		string $value,
		string $format,
	): self
	{
		return new self(sprintf('Can not create DateTime object from source "%s" with format "%s".', $value, $format), 0, null);
	}

}
