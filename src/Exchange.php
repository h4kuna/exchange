<?php declare(strict_types = 1);

namespace h4kuna\Exchange;

use ArrayAccess;
use h4kuna\Exchange\Exceptions\UnknownCurrencyException;
use h4kuna\Exchange\RatingList\RatingListInterface;
use IteratorAggregate;
use Override;
use function strtoupper;

/**
 * @implements IteratorAggregate<string, CurrencyInterface>
 * @implements ArrayAccess<string, CurrencyInterface>
 *
 * @since 2009-06-22 - version 0.5
 */
class Exchange implements IteratorAggregate, ArrayAccess
{

	private CurrencyInterface $from;

	private CurrencyInterface $to;


	/**
	 * @param RatingListInterface<CurrencyInterface> $ratingList
	 *
	 * @throws UnknownCurrencyException
	 */
	public function __construct(
		string|CurrencyInterface $from,
		public readonly RatingListInterface $ratingList,
		string|CurrencyInterface|null $to = null,
	)
	{
		$this->from = $from instanceof CurrencyInterface ? $from : $this->get($from);
		$this->to = $to === null
			? $this->from
			: ($to instanceof CurrencyInterface ? $to : $this->get($to));
	}

	/**
	 * @throws UnknownCurrencyException
	 */
	public function get(string $code): CurrencyInterface
	{
		return $this->ratingList->getSafe($code);
	}

	/**
	 * Transfer number by exchange rate.
	 *
	 * @throws UnknownCurrencyException
	 */
	public function change(
		float|int|null $price,
		?string $from = null,
		?string $to = null,
	): float
	{
		if ($price === 0 || $price === 0.0 || $price === null) {
			return .0;
		}

		$from = $this->getFrom($from);
		$to = $this->getTo($to);
		if ($to !== $from) {
			$price *= $from->getRate() / $to->getRate();
		}

		return (float) $price;
	}

	/**
	 * @throws UnknownCurrencyException
	 */
	public function getFrom(?string $from = null): CurrencyInterface
	{
		if ($from === null) {
			return $this->from;
		}

		return $this->get($from);
	}

	/**
	 * @throws UnknownCurrencyException
	 */
	public function getTo(?string $to = null): CurrencyInterface
	{
		if ($to === null) {
			return $this->to;
		}

		return $this->get($to);
	}

	public function isValid(): bool
	{
		return $this->ratingList->isValid();
	}

	/**
	 * @return RatingListInterface<CurrencyInterface>
	 */
	#[Override]
	public function getIterator(): RatingListInterface
	{
		return $this->ratingList;
	}

	#[Override]
	public function offsetExists(mixed $offset): bool
	{
		return $this->ratingList->offsetExists(strtoupper($offset));
	}

	#[Override]
	public function offsetGet(mixed $offset): CurrencyInterface
	{
		return $this->get($offset);
	}

	#[Override]
	public function offsetSet(
		mixed $offset,
		mixed $value,
	): void
	{
		$this->ratingList->offsetSet($offset, $value);
	}

	#[Override]
	public function offsetUnset(mixed $offset): void
	{
		$this->ratingList->offsetUnset($offset);
	}

}
