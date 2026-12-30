<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Currency;

use h4kuna\Exchange\CurrencyInterface;

final class Property implements CurrencyInterface
{

	private readonly float $rate;


	public function __construct(
		public readonly int $foreign,
		public readonly float $home,
		private readonly string $code,
	)
	{
		$this->rate = $this->foreign === 0 ? 0.0 : $this->home / $this->foreign;
	}

	public function getRate(): float
	{
		return $this->rate;
	}

	public function getCode(): string
	{
		return $this->code;
	}

	public function __toString(): string
	{
		return $this->getCode();
	}

}
