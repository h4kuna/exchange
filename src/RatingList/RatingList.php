<?php declare(strict_types = 1);

namespace h4kuna\Exchange\RatingList;

use ArrayIterator;
use DateTime;
use DateTimeImmutable;
use h4kuna\Exchange\CurrencyInterface;
use h4kuna\Exchange\Exceptions\LogicException;
use h4kuna\Exchange\Exceptions\UnknownCurrencyException;
use Override;
use function strtoupper;

/**
 * Serializable, remember if you want to rename!
 */
final class RatingList implements RatingListInterface
{

	/**
	 * @param array<string, CurrencyInterface> $properties
	 */
	public function __construct(
		private DateTimeImmutable $date,
		private ?DateTimeImmutable $request, // null is today
		private ?DateTime $expire, // not null is for current
		private array $properties,
	)
	{
	}

	#[Override]
	public function getRequest(): ?DateTimeImmutable
	{
		return $this->request;
	}

	/**
	 * @return ArrayIterator<string, CurrencyInterface>
	 */
	#[Override]
	public function getIterator(): ArrayIterator
	{
		return new ArrayIterator($this->properties);
	}

	#[Override]
	public function offsetGet(mixed $offset): CurrencyInterface
	{
		return $this->get($offset);
	}

	#[Override]
	public function get(string $code): CurrencyInterface
	{
		// no check if exist for fast
		return $this->properties[$code];
	}

	#[Override]
	public function offsetSet(
		mixed $offset,
		mixed $value,
	): void
	{
		throw new LogicException('deny, readonly');
	}

	#[Override]
	public function offsetUnset(mixed $offset): void
	{
		throw new LogicException('deny, readonly');
	}

	#[Override]
	public function getSafe(string $code): CurrencyInterface
	{
		$code = strtoupper($code);
		if ($this->offsetExists($code) === false) {
			throw new UnknownCurrencyException($code === '' ? '[empty string]' : $code);
		}

		return $this->get($code);
	}

	#[Override]
	public function offsetExists(mixed $offset): bool
	{
		return isset($this->properties[$offset]);
	}

	#[Override]
	public function getDate(): DateTimeImmutable
	{
		return $this->date;
	}

	#[Override]
	public function getExpire(): ?DateTime
	{
		return $this->expire;
	}

	#[Override]
	public function isValid(): bool
	{
		if ($this->expire === null) {
			return true;
		}

		return $this->expire > new DateTime();
	}

}
